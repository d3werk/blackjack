<?php
declare(strict_types=1);

namespace D3werk\Blackjack\Service;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use DomainException;
use TYPO3\CMS\Core\PasswordPolicy\PasswordPolicyAction;
use TYPO3\CMS\Core\PasswordPolicy\PasswordPolicyValidator;
use TYPO3\CMS\Core\PasswordPolicy\Validator\Dto\ContextData;
use Symfony\Component\Mime\Email;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Mail\MailerInterface;

final class Registration
{
    private readonly Connection $db;

    public function __construct(
        ConnectionPool $pool,
        private readonly PasswordHashFactory $hashes,
        private readonly MailerInterface $mailer,
    ) {
        $this->db = $pool->getConnectionForTable('fe_users');
    }

    public function configured(int $pid, int $group, string $sender): bool
    {
        return $pid > 0 && $group > 0 && filter_var($sender,FILTER_VALIDATE_EMAIL)
            && $this->db->fetchOne('SELECT uid FROM pages WHERE uid=? AND doktype=254 AND deleted=0',[$pid])
            && $this->db->fetchOne('SELECT uid FROM fe_groups WHERE uid=? AND pid=? AND deleted=0 AND hidden=0',[$group,$pid]);
    }

    private function key(string $value): string
    {
        return hash_hmac('sha256',$value,$GLOBALS['TYPO3_CONF_VARS']['SYS']['encryptionKey']);
    }

    private function reserve(string $id, string $digest, int $ttl): bool
    {
        try {
            $this->db->insert('tx_blackjack_ticket', ['ticket_id'=>$id,'digest'=>$digest,'expires'=>time()+$ttl]);
            return true;
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }

    private function exists(string $email): bool
    {
        return (bool)$this->db->fetchOne(
            'SELECT uid FROM fe_users WHERE deleted=0 AND (LOWER(username)=? OR LOWER(email)=?)',
            [$email,$email]
        );
    }

    public function process(string $action, array $data, int $pid, int $group, string $sender, string $ip): string
    {
        $email = strtolower(trim($data['email'] ?? ''));
        if (strlen($email)>80 || !filter_var($email,FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Bitte gib eine gültige E-Mail-Adresse mit maximal 80 Zeichen ein.');
        }
        $id = $this->key("register:$pid:$group:$email");
        $this->db->executeStatement('DELETE FROM tx_blackjack_ticket WHERE expires<=?', [time()]);
        if ($action === 'send') {
            $message = 'Für neue Adressen senden wir einen Code. Er gilt 10 Minuten. Prüfe auch deinen Spam-Ordner. Bestehende Konten nutzen die Anmeldung.';
            if (!$this->reserve($this->key('ip:'.$ip),'',60) || $this->exists($email)) {
                return $message;
            }
            $code = strtoupper(bin2hex(random_bytes(6)));
            if (!$this->reserve($id,$this->key($id.$code),600)) {
                return $message;
            }
            try {
                $this->mailer->send((new Email())->from($sender)->to($email)
                    ->subject('Blackjack – Registrierung bestätigen')
                    ->text("Dein Bestätigungscode lautet $code.\nEr gilt 10 Minuten. Gib ihn nur auf der Spielseite ein. Falls du die Registrierung nicht angefordert hast, ignoriere diese Nachricht."));
            } catch (\Throwable $e) {
                $this->db->delete('tx_blackjack_ticket',['ticket_id'=>$id]);
                throw $e;
            }
            return $message;
        }
        $pw = $data['password'] ?? '';
        if (mb_strlen($pw)<15 || strlen($pw)>72 || str_contains($pw,"\0") || trim($pw)==='' || $pw !== ($data['repeat'] ?? '')) {
            throw new DomainException('Prüfe beide Passwörter. Sie müssen übereinstimmen und mindestens 15 Zeichen, höchstens 72 Byte lang sein.');
        }
        $policy = new PasswordPolicyValidator(PasswordPolicyAction::NEW_USER_PASSWORD,
            (string)($GLOBALS['TYPO3_CONF_VARS']['FE']['passwordPolicy'] ?? ''));
        if (!$policy->isValidPassword($pw,new ContextData('FE','',$email))) {
            throw new DomainException('Die Passwortregeln der Website sind nicht erfüllt. '.implode(' ', $policy->getValidationErrors()));
        }
        $bad = 'Code ungültig oder abgelaufen. Fordere nach 10 Minuten einen neuen Code an.';
        $code = strtoupper(trim($data['code'] ?? ''));
        $digest = $this->key($id.$code);
        if ($this->db->executeStatement(
            'UPDATE tx_blackjack_ticket SET attempts=attempts+1 WHERE ticket_id=? AND expires>? AND attempts<5',
            [$id,time()]
        ) !== 1) {
            throw new DomainException($bad);
        }
        $this->db->transactional(function () use ($id,$digest,$email,$pid,$group,$pw,$bad): void {
            if ($this->db->executeStatement(
                'DELETE FROM tx_blackjack_ticket WHERE ticket_id=? AND digest=? AND expires>?',[$id,$digest,time()]
            ) !== 1 || $this->exists($email)) {
                throw new DomainException($bad);
            }
            $hash = $this->hashes->getDefaultHashInstance('FE')->getHashedPassword($pw);
            if (!$hash) {
                throw new \RuntimeException('Password hashing failed');
            }
            $this->db->insert('fe_users', [
                'pid'=>$pid,'username'=>$email,'email'=>$email,'usergroup'=>(string)$group,
                'password'=>$hash,'crdate'=>time(),'tstamp'=>time(),'disable'=>0,'deleted'=>0,
            ]);
        });
        return 'Dein Konto ist aktiv. Melde dich mit deiner E-Mail-Adresse und deinem Passwort an.';
    }
}
