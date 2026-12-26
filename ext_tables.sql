CREATE TABLE tx_blackjack_player (
    player_id int unsigned NOT NULL,
    revision int unsigned DEFAULT 0 NOT NULL,
    nickname varchar(12) DEFAULT '' NOT NULL,
    game_state text NOT NULL,
    best int unsigned DEFAULT 0 NOT NULL,
    hands int unsigned DEFAULT 0 NOT NULL,
    achieved int unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (player_id),
    UNIQUE KEY player_name (nickname),
    KEY ranking (best,achieved)
);

CREATE TABLE tx_blackjack_ticket (
    ticket_id varchar(64) NOT NULL,
    digest varchar(64) DEFAULT '' NOT NULL,
    expires int unsigned DEFAULT 0 NOT NULL,
    attempts int unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (ticket_id),
    KEY expiry (expires)
);
