# Danger Zone

The administrator can review bookings, hikers, equipment and stock adjustments. Hiker and equipment deletions include entire linked bookings. Equipment deletion includes adjustment history. Removing adjustment history alone leaves stock quantities unchanged. Uploaded files remain on disk.

Any payment attempt protects its booking, lines, hiker and equipment, including after failure or refund. A selection, category clear or full reset touching protected records is rejected in full, both at preview and during the locked transaction. Foreign keys stay enabled. No financial deletion category exists.

Clear Category includes all pages regardless of search. Reset preserves administrator accounts, configuration and the deletion audit log. Back up first and confirm recovery of outstanding equipment before deleting active rentals. Review requires administrator access, CSRF protection, password verification, typed confirmation and a single-use token. Audit events go to writable/logs/danger-zone-audit.jsonl.
