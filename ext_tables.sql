CREATE TABLE tx_blackjack_player (
    player_id int unsigned NOT NULL,
    revision int unsigned DEFAULT 0 NOT NULL,
    nickname varchar(12) DEFAULT '' NOT NULL,
    game_state text NOT NULL,
    best int unsigned DEFAULT 0 NOT NULL,
    hands int unsigned DEFAULT 0 NOT NULL,
    achieved int unsigned DEFAULT 0 NOT NULL,
    total_rounds int unsigned DEFAULT 0 NOT NULL,
    total_wins int unsigned DEFAULT 0 NOT NULL,
    total_losses int unsigned DEFAULT 0 NOT NULL,
    total_pushes int unsigned DEFAULT 0 NOT NULL,
    total_blackjacks int unsigned DEFAULT 0 NOT NULL,
    total_stake bigint DEFAULT 0 NOT NULL,
    total_net bigint DEFAULT 0 NOT NULL,
    last_played int unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (player_id),
    UNIQUE KEY player_name (nickname),
    KEY ranking (best,achieved)
);

CREATE TABLE tx_blackjack_round (
    player_id int unsigned NOT NULL,
    revision int unsigned NOT NULL,
    played_at int unsigned NOT NULL,
    stake int unsigned NOT NULL,
    net int NOT NULL,
    bank int unsigned NOT NULL,
    wins int unsigned NOT NULL,
    losses int unsigned NOT NULL,
    pushes int unsigned NOT NULL,
    blackjacks int unsigned NOT NULL,
    PRIMARY KEY (player_id,revision),
    KEY chronology (played_at,player_id,revision)
);

CREATE TABLE tx_blackjack_ticket (
    ticket_id varchar(64) NOT NULL,
    digest varchar(64) DEFAULT '' NOT NULL,
    expires int unsigned DEFAULT 0 NOT NULL,
    attempts int unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (ticket_id),
    KEY expiry (expires)
);
