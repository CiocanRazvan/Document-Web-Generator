alter table users add column role varchar(10) default 'user';
alter table users add column is_active boolean default true;