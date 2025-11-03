create database moriii;
use moriii;

create table usuarios(
id_usuario int primary key auto_increment not null,
email  nvarchar(200) not null  unique, 
pass nvarchar(200) not null
);
create table pedidos(
id_pedidos int auto_increment primary key, 
nom nvarchar(200) not null,
dpi bigint not null,
tel int not null,
direc nvarchar(200) not null,
total real(10,2) not null,
items JSON  NOT NULL   
);

ALTER TABLE pedidos
ADD COLUMN estado ENUM('pendiente','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente';

create table administradores(
id_admin int primary key auto_increment not null,
email  nvarchar(200) not null  unique, 
pass nvarchar(200) not null
);
insert into administradores(email,pass)
values('Aleav@gmail.com','molly');

select* from administradores;
select * from usuarios;
select * from pedidos;