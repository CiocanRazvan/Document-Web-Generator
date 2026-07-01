alter table templates drop column team_id;
drop table team_members;
drop table teams;
alter table templates add column user_id integer references users(id);
ALTER TABLE templates ADD COLUMN description TEXT;