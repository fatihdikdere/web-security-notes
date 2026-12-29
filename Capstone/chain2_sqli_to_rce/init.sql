-- Capstone 2 — DB kurulumu (shop)
-- postgres docker init: POSTGRES_DB=shop içinde, superuser olarak çalışır.

CREATE TABLE products (id serial, name text, price int);
INSERT INTO products (name, price) VALUES
  ('Coffee Mug', 12), ('Hoodie', 45), ('Sticker Pack', 5);

CREATE TABLE users (id serial, username text, password text);
INSERT INTO users (username, password) VALUES
  ('administrator', 's3cr3t_admin_pw'),
  ('carlos', 'carlospass');

-- ZAFİYETİN PARÇASI: uygulama DB'ye SUPERUSER ile bağlanıyor.
-- COPY FROM PROGRAM (RCE) superuser gerektirir; gerçek dünyada en sık yapılan hata.
CREATE USER appuser WITH SUPERUSER PASSWORD 'apppass';
GRANT ALL ON ALL TABLES IN SCHEMA public TO appuser;
