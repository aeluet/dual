# ADR-0009 · Invitations table with token hash (A-1)

- **Status:** accepted (plan ADR-09, SEC-08)
- **Decision:** `invitations(user_id, placement_id NULL, email, token_hash, expires_at, used_at, revoked_at, sent_by)`. `InviteUser` revokes pending ones, stores `sha256(token)`, mails `URL::temporarySignedRoute('invitations.show', +7 days, {invitation, token})`. `AcceptInvitation` checks hash/used/revoked/expired under a row lock; the `signed` middleware checks the signature. The invitee `User` exists beforehand with `active=false` and no password. Generic: staff (E1) and students (E7, passing the placement and audience `student`). `placements.invitation_status` is a cache that E7 updates (listener on `InvitationAccepted`).
