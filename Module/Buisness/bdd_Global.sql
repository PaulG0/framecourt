CREATE TABLE Users__users(
   Id_users INT AUTO_INCREMENT,
   firstname VARCHAR(100) ,
   lastname VARCHAR(255) ,
   login VARCHAR(100) ,
   password TEXT,
   mail TEXT,
   token TEXT,
   date_created DATE,
   date_last_modified DATE,
   status TINYINT,
   perm TINYINT,
   PRIMARY KEY(Id_users)
);

CREATE TABLE Users__compagny(
   Id_compagny INT AUTO_INCREMENT,
   name VARCHAR(50) ,
   PRIMARY KEY(Id_compagny)
);

CREATE TABLE Core__module(
   Id_moduleProject INT AUTO_INCREMENT,
   name VARCHAR(50) ,
   active TINYINT,
   name_public VARCHAR(50) ,
   PRIMARY KEY(Id_moduleProject)
);

CREATE TABLE Users__user_groupe(
   Id_user_groupe INT AUTO_INCREMENT,
   name VARCHAR(50) ,
   date_created DATE,
   date_last_modified DATE,
   PRIMARY KEY(Id_user_groupe)
);

CREATE TABLE Core__pages(
   Id_Core_pages INT AUTO_INCREMENT,
   url_path TEXT,
   page_path TEXT,
   active TINYINT,
   perm INT,
   Id_moduleProject INT,
   PRIMARY KEY(Id_Core_pages),
   FOREIGN KEY(Id_moduleProject) REFERENCES Core__module(Id_moduleProject)
);

CREATE TABLE Users__work(
   Id_users INT,
   Id_compagny INT,
   PRIMARY KEY(Id_users, Id_compagny),
   FOREIGN KEY(Id_users) REFERENCES Users__users(Id_users),
   FOREIGN KEY(Id_compagny) REFERENCES Users__compagny(Id_compagny)
);

CREATE TABLE Users__userModulePerm(
   Id_users INT,
   Id_moduleProject INT,
   level INT,
   PRIMARY KEY(Id_users, Id_moduleProject),
   FOREIGN KEY(Id_users) REFERENCES Users__users(Id_users),
   FOREIGN KEY(Id_moduleProject) REFERENCES Core__module(Id_moduleProject)
);

CREATE TABLE Users__userMember(
   Id_users INT,
   Id_user_groupe INT,
   PRIMARY KEY(Id_users, Id_user_groupe),
   FOREIGN KEY(Id_users) REFERENCES Users__users(Id_users),
   FOREIGN KEY(Id_user_groupe) REFERENCES Users__user_groupe(Id_user_groupe)
);

CREATE TABLE Users__groupModulePerm(
   Id_moduleProject INT,
   Id_user_groupe INT,
   level INT,
   PRIMARY KEY(Id_moduleProject, Id_user_groupe),
   FOREIGN KEY(Id_moduleProject) REFERENCES Core__module(Id_moduleProject),
   FOREIGN KEY(Id_user_groupe) REFERENCES Users__user_groupe(Id_user_groupe)
);

CREATE TABLE Users__compagnyModule(
   Id_compagny INT,
   Id_moduleProject INT,
   PRIMARY KEY(Id_compagny, Id_moduleProject),
   FOREIGN KEY(Id_compagny) REFERENCES Users__compagny(Id_compagny),
   FOREIGN KEY(Id_moduleProject) REFERENCES Core__module(Id_moduleProject)
);

CREATE TABLE Users__compagnyUserGroup(
   Id_compagny INT,
   Id_user_groupe INT,
   PRIMARY KEY(Id_compagny, Id_user_groupe),
   FOREIGN KEY(Id_compagny) REFERENCES Users__compagny(Id_compagny),
   FOREIGN KEY(Id_user_groupe) REFERENCES Users__user_groupe(Id_user_groupe)
);

