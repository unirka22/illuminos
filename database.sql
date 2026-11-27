-- Illuminos: структура и данные БД (MariaDB). Импорт: phpMyAdmin -> Импорт -> выбрать этот файл
CREATE DATABASE IF NOT EXISTS illuminos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE illuminos;
SET NAMES utf8mb4;
SET @p = 'https://image.tmdb.org/t/p/w500/';

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments, history, favorites, episodes, title_genres, titles, genres, plans, users;
SET FOREIGN_KEY_CHECKS = 1;

-- Пользователи (роли: user, subscriber, admin)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('user','subscriber','admin') NOT NULL DEFAULT 'user',
  sub_until DATE NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Жанры
CREATE TABLE genres (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL,
  slug VARCHAR(40) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Фильмы и сериалы
CREATE TABLE titles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('movie','series') NOT NULL,
  title VARCHAR(150) NOT NULL,
  year SMALLINT NOT NULL,
  description TEXT NOT NULL,
  poster VARCHAR(255) NOT NULL,
  trailer VARCHAR(20) NOT NULL,
  rating DECIMAL(3,1) NOT NULL DEFAULT 0,
  age VARCHAR(5) NOT NULL DEFAULT '16+',
  duration VARCHAR(30) NOT NULL,
  director VARCHAR(150) NOT NULL,
  cast_list VARCHAR(400) NOT NULL,
  is_popular TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (type), INDEX (year)
) ENGINE=InnoDB;

CREATE TABLE title_genres (
  title_id INT NOT NULL, genre_id INT NOT NULL,
  PRIMARY KEY (title_id, genre_id),
  FOREIGN KEY (title_id) REFERENCES titles(id) ON DELETE CASCADE,
  FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Эпизоды сериалов
CREATE TABLE episodes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title_id INT NOT NULL, season TINYINT NOT NULL, num TINYINT NOT NULL,
  name VARCHAR(150) NOT NULL, duration VARCHAR(20) NOT NULL,
  FOREIGN KEY (title_id) REFERENCES titles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Избранное и история просмотра
CREATE TABLE favorites (
  user_id INT NOT NULL, title_id INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, title_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (title_id) REFERENCES titles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE history (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL, title_id INT NOT NULL,
  viewed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (title_id) REFERENCES titles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Тарифы и платежи
CREATE TABLE plans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(40) NOT NULL, price INT NOT NULL, days INT NOT NULL,
  features TEXT NOT NULL, is_hit TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL, plan_id INT NOT NULL, amount INT NOT NULL,
  method VARCHAR(20) NOT NULL, card_last4 VARCHAR(4) NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'paid',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (plan_id) REFERENCES plans(id)
) ENGINE=InnoDB;

-- Тестовые аккаунты (пароль у всех: password)
INSERT INTO users (name,email,password,role,sub_until) VALUES
('Администратор','admin@illuminos.ru','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',NULL),
('Мария Подписчик','sub@illuminos.ru','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','subscriber',DATE_ADD(CURDATE(), INTERVAL 30 DAY)),
('Иван Пользователь','user@illuminos.ru','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL);

INSERT INTO genres (id,name,slug) VALUES
(1,'Драма','drama'),(2,'Комедия','comedy'),(3,'Ужасы','horror'),(4,'Фантастика','scifi'),
(5,'Триллер','thriller'),(6,'Криминал','crime'),(7,'Фэнтези','fantasy'),(8,'Боевик','action');

INSERT INTO plans (id,name,price,days,features,is_hit) VALUES
(1,'Старт',299,30,'Качество HD|1 устройство|Весь каталог фильмов и сериалов|Реклама между сериями',0),
(2,'Комфорт',499,30,'Качество Full HD|2 устройства одновременно|Без рекламы|Новинки в день премьеры',1),
(3,'Максимум',4990,365,'Качество 4K и HDR|4 устройства одновременно|Без рекламы|Новинки в день премьеры|Две недели в подарок при оплате за год',0);

-- Фильмы и сериалы (обложки: CDN TMDB, трейлеры: YouTube)
INSERT INTO titles (id,type,title,year,description,poster,trailer,rating,age,duration,director,cast_list,is_popular) VALUES
(1,'movie','Начало',2010,'Вор, крадущий секреты из снов, получает шанс вернуть себе прошлую жизнь — если сумеет внедрить идею в чужое сознание.',CONCAT(@p,'ljsZTbVsrQSqZgWeep2B1QiDKuh.jpg'),'YoHD9XEInc0',8.8,'16+','2 ч 28 мин','Кристофер Нолан','Леонардо ДиКаприо, Джозеф Гордон-Левитт, Эллиот Пейдж, Том Харди',1),
(2,'movie','Тёмный рыцарь',2008,'Бэтмен, Гордон и Харви Дент объявляют войну мафии, но на пути встаёт Джокер — хаос, не знающий границ.',CONCAT(@p,'qJ2tW6WMUDux911r6m7haRef0WH.jpg'),'EXeTwQWrcwY',9.0,'16+','2 ч 32 мин','Кристофер Нолан','Кристиан Бейл, Хит Леджер, Аарон Экхарт, Мэгги Джилленхол',1),
(3,'movie','Интерстеллар',2014,'Когда Земля умирает, группа исследователей отправляется через червоточину в поисках нового дома для человечества.',CONCAT(@p,'gEU2QniE6E77NI6lCU6MxlNBvIx.jpg'),'zSWdZVtXT7E',8.7,'12+','2 ч 49 мин','Кристофер Нолан','Мэттью Макконахи, Энн Хэтэуэй, Джессика Честейн, Майкл Кейн',1),
(4,'movie','Крёстный отец',1972,'Стареющий глава мафиозного клана передаёт власть сыну, который не хотел такой жизни.',CONCAT(@p,'3bhkrj58Vtu7enYsRolD1fZdja1.jpg'),'sY1S34973zA',9.2,'18+','2 ч 55 мин','Фрэнсис Форд Коппола','Марлон Брандо, Аль Пачино, Джеймс Каан, Роберт Дювалл',1),
(5,'movie','Криминальное чтиво',1994,'Несколько историй из жизни лос-анджелесских бандитов сплетаются в один нелинейный сюжет.',CONCAT(@p,'d5iIlFn5s0ImszYzBPb8JPIfbXD.jpg'),'s7EdQ4FqbhY',8.9,'18+','2 ч 34 мин','Квентин Тарантино','Джон Траволта, Сэмюэл Л. Джексон, Ума Турман, Брюс Уиллис',0),
(6,'movie','Бойцовский клуб',1999,'Страдающий бессонницей офисный работник и харизматичный торговец мылом создают подпольный клуб драк.',CONCAT(@p,'pB8BM7pdSp6B6Ih7QZ4DrQ3PmJK.jpg'),'qtRKdVHc-cE',8.8,'18+','2 ч 19 мин','Дэвид Финчер','Эдвард Нортон, Брэд Питт, Хелена Бонем Картер',0),
(7,'movie','Матрица',1999,'Хакер узнаёт, что привычный мир — компьютерная иллюзия, и присоединяется к восстанию против машин.',CONCAT(@p,'f89U3ADr1oiB1s9GkdPOEpXUk5H.jpg'),'vKQi3bBA1y8',8.7,'16+','2 ч 16 мин','Лана и Лилли Вачовски','Киану Ривз, Лоуренс Фишбёрн, Кэрри-Энн Мосс, Хьюго Уивинг',1),
(8,'movie','Паразиты',2019,'Бедная семья по очереди проникает в дом богатых хозяев — пока не обнаруживает, что в нём есть свои секреты.',CONCAT(@p,'7IiTTgloJzvGI1TAYymCfbfl3vT.jpg'),'5xH0HfJHsaY',8.5,'16+','2 ч 12 мин','Пон Чжун-хо','Сон Кан-хо, Ли Сон-гюн, Чо Ёджон, Чхве У-щик',0),
(9,'movie','Джокер',2019,'Неудачливый комик из Готэма шаг за шагом превращается в символ городского безумия.',CONCAT(@p,'udDclJoHjfjb8Ekgsd4FDteOkCU.jpg'),'zAGVQLHvwOY',8.4,'18+','2 ч 2 мин','Тодд Филлипс','Хоакин Феникс, Роберт Де Ниро, Зази Битц',1),
(10,'movie','Побег из Шоушенка',1994,'Банкир, осуждённый за убийство, которого не совершал, находит надежду и дружбу за стенами тюрьмы.',CONCAT(@p,'9cqNxx0GxF0bflZmeSMuL5tnGzr.jpg'),'6hB3S9bIaco',9.1,'16+','2 ч 22 мин','Фрэнк Дарабонт','Тим Роббинс, Морган Фриман, Боб Гантон',0),
(11,'movie','Дюна',2021,'Юный наследник знатного рода отправляется на опасную пустынную планету — единственный источник самого ценного вещества во Вселенной.',CONCAT(@p,'d5NXSklXo0qyIYkgV94XAgMIckC.jpg'),'n9xhJrPXop4',8.0,'12+','2 ч 35 мин','Дени Вильнёв','Тимоти Шаламе, Зендея, Ребекка Фергюсон, Оскар Айзек',1),
(12,'movie','Оппенгеймер',2023,'История физика, возглавившего Манхэттенский проект, и цены, которую пришлось заплатить за создание атомной бомбы.',CONCAT(@p,'8Gxv8gSFCU0XGDykEGv7zR1n2ua.jpg'),'uYPbbksJxIg',8.3,'18+','3 ч 0 мин','Кристофер Нолан','Киллиан Мёрфи, Эмили Блант, Мэтт Дэймон, Роберт Дауни-мл.',1),
(13,'movie','Отель «Гранд Будапешт»',2014,'Легендарный консьерж и его юный помощник попадают в детективную историю с украденной картиной и наследством.',CONCAT(@p,'eWdyYQreja6JGCzqHWXpWHDrrPo.jpg'),'1Fg5iWmQjwk',8.1,'16+','1 ч 39 мин','Уэс Андерсон','Рэйф Файнс, Тони Револори, Сирша Ронан, Тильда Суинтон',0),
(14,'movie','Сияние',1980,'Писатель с семьёй становится зимним смотрителем уединённого отеля, и зло постепенно захватывает его разум.',CONCAT(@p,'b6ko0IKC8MdYBBPkkA1aBPLe2yz.jpg'),'S014oGZiSdI',8.4,'18+','2 ч 26 мин','Стэнли Кубрик','Джек Николсон, Шелли Дювалл, Дэнни Ллойд',0),
(15,'movie','Тихое место',2018,'Семья выживает в мире, где любой звук привлекает охотящихся на слух существ.',CONCAT(@p,'nAU74GmpUk7t5iklEp3bufwDq4n.jpg'),'WR7cc5t7tv8',7.5,'16+','1 ч 30 мин','Джон Красински','Эмили Блант, Джон Красински, Миллисент Симмондс',0),
(16,'movie','Оно',2017,'Группа подростков из Дерри сталкивается с древним злом, принимающим облик клоуна Пеннивайза.',CONCAT(@p,'9E2y5Q7WlCVNEhP5GiVTjhEhx1o.jpg'),'xKJmEC5ieOk',7.3,'18+','2 ч 15 мин','Андрес Мускетти','Билл Скарсгард, Джеден Либерер, Софи Лиллис',0),
(17,'movie','Мальчишник в Вегасе',2009,'Трое друзей просыпаются после холостяцкой вечеринки без памяти и без жениха.',CONCAT(@p,'uluhlXubGu1VxU63X9VHCLWDAYP.jpg'),'tcdUhdOlz9M',7.7,'18+','1 ч 40 мин','Тодд Филлипс','Брэдли Купер, Эд Хелмс, Зак Галифианакис',0),
(18,'movie','Один дома',1990,'Восьмилетний Кевин случайно остаётся один на Рождество и защищает дом от двух незадачливых грабителей.',CONCAT(@p,'onTSipZ8R3bliBdKfPtsDuHTdlL.jpg'),'jEDaVHmw7r4',8.3,'6+','1 ч 43 мин','Крис Коламбус','Маколей Калкин, Джо Пеши, Дэниэл Стерн, Кэтрин О''Хара',0),
(19,'series','Во все тяжкие',2008,'Школьный учитель химии узнаёт о раке лёгких и начинает варить метамфетамин, чтобы обеспечить семью.',CONCAT(@p,'ggFHVNu6YYI5L9pCfOacjizRGt.jpg'),'HhesaQXLuRY',9.5,'18+','5 сезонов','Винс Гиллиган','Брайан Крэнстон, Аарон Пол, Анна Ганн, Дин Норрис',1),
(20,'series','Очень странные дела',2016,'В маленьком городке исчезает мальчик, а за его поиски берутся друзья, мать и местный шериф — и сталкиваются с тайнами лаборатории.',CONCAT(@p,'49WJfeN0moxb9IPfGn8AIqMGskD.jpg'),'b9EkMc79ZSU',8.6,'16+','5 сезонов','Мэтт и Росс Даффер','Милли Бобби Браун, Финн Вулфхард, Вайнона Райдер, Дэвид Харбор',1),
(21,'series','Игра престолов',2011,'Знатные семьи Вестероса борются за Железный трон, пока на севере просыпается древняя угроза.',CONCAT(@p,'1XS1oqL89opfnbLl8WnZY1O1uJx.jpg'),'bjqEWgDVPe0',9.2,'18+','8 сезонов','Дэвид Бениофф, Д. Б. Уайсс','Эмилия Кларк, Кит Харингтон, Питер Динклэйдж, Лина Хиди',1),
(22,'series','Ведьмак',2019,'Охотник на чудовищ Геральт из Ривии пытается найти своё место в мире, где люди часто страшнее монстров.',CONCAT(@p,'7vjaCdMw15FEbXyLQTVa04URsPm.jpg'),'ndl1W4ltcmg',8.0,'18+','3 сезона','Лорен Шмидт Хиссрич','Генри Кавилл, Аня Чалотра, Фрейя Аллан',0),
(23,'series','Острые козырьки',2013,'Бирмингем после Первой мировой: банда Шелби хочет превратить уличный бизнес в империю.',CONCAT(@p,'vUUqzWa2LnHIVqkaKVlVGkVcZIW.jpg'),'oVzVdvGIC7U',8.8,'18+','6 сезонов','Стивен Найт','Киллиан Мёрфи, Хелен Маккрори, Пол Андерсон, Том Харди',0),
(24,'series','Игра в кальмара',2021,'Сотни должников соглашаются сыграть в детские игры на смертельных условиях ради огромного приза.',CONCAT(@p,'dDlEmu3EZ0Pgg93K2SVNLCjCSvE.jpg'),'oqxAJKy0ii4',8.0,'18+','3 сезона','Хван Дон-хёк','Ли Джон-джэ, Пак Хэ-су, Ви Ха-джун, Чон Хо-ён',1),
(25,'series','Чернобыль',2019,'Хроника крупнейшей техногенной катастрофы XX века и людей, которые ценой жизни остановили её последствия.',CONCAT(@p,'hlLXt2tOPT6RRnjiUmoxyG1LTFi.jpg'),'s9APLXM9Ei8',9.3,'18+','1 сезон','Крэйг Мэйзин','Джаред Харрис, Стеллан Скарсгард, Эмили Уотсон',1),
(26,'series','Лучше звоните Солу',2015,'История Джимми Макгилла — начинающего адвоката, которому ещё предстоит стать Солом Гудманом.',CONCAT(@p,'fC2HDm5t0kHl7mTm7jxMR31b7by.jpg'),'HN4oydykJFc',8.9,'16+','6 сезонов','Винс Гиллиган, Питер Гулд','Боб Оденкёрк, Джонатан Бэнкс, Рея Сихорн, Майкл Мандо',0),
(27,'series','Тьма',2017,'Исчезновение ребёнка в немецком городке раскрывает тайну, связывающую четыре семьи через несколько поколений.',CONCAT(@p,'apbrbWs8M9lyOpJYU5WXrpFbk1Z.jpg'),'rrwycJ08PSA',8.7,'18+','3 сезона','Баран бо Одар','Луис Хофманн, Лиза Викари, Оливер Мазуччи',0),
(28,'series','Пацаны',2019,'Группа обычных людей противостоит супергероям, которые давно злоупотребляют своей властью.',CONCAT(@p,'2zmTngn1tYC1AvfnrFLhxeD82hz.jpg'),'M1bhOaLV4FU',8.5,'18+','4 сезона','Эрик Крипке','Карл Урбан, Джек Куэйд, Энтони Старр, Эрин Мориарти',1);

INSERT INTO title_genres (title_id,genre_id) VALUES
(1,4),(1,5),(1,8),(2,8),(2,6),(2,1),(3,4),(3,1),(4,1),(4,6),(5,6),(5,5),(6,1),(6,5),(7,4),(7,8),
(8,1),(8,5),(8,2),(9,1),(9,6),(9,5),(10,1),(10,6),(11,4),(11,8),(11,1),(12,1),(13,2),(13,1),(13,6),
(14,3),(14,5),(15,3),(15,4),(15,5),(16,3),(17,2),(18,2),(19,1),(19,6),(19,5),(20,4),(20,3),(20,5),
(21,7),(21,1),(21,8),(22,7),(22,8),(23,6),(23,1),(24,1),(24,5),(25,1),(25,5),(26,1),(26,6),(26,2),
(27,4),(27,5),(27,1),(28,8),(28,2),(28,4);

INSERT INTO episodes (title_id,season,num,name,duration) VALUES
(19,1,1,'Пилотный эпизод','58 мин'),(19,1,2,'Кот в мешке','48 мин'),(19,1,3,'…И мешок в реке','48 мин'),(19,1,4,'Больной рак','48 мин'),
(20,1,1,'Глава первая: Исчезновение Уилла Байерса','47 мин'),(20,1,2,'Глава вторая: Чудачка на Мейпл-стрит','55 мин'),(20,1,3,'Глава третья: Сказка','52 мин'),(20,1,4,'Глава четвёртая: Тело','51 мин'),
(21,1,1,'Зима близко','62 мин'),(21,1,2,'Королевский тракт','56 мин'),(21,1,3,'Лорд Сноу','58 мин'),
(24,1,1,'Красный свет, зелёный свет','60 мин'),(24,1,2,'Ад','62 мин'),(24,1,3,'Человек с зонтиком','55 мин'),
(25,1,1,'1:23:45','65 мин'),(25,1,2,'Просим сохранять спокойствие','66 мин'),(25,1,3,'Раскройся, земля','67 мин'),(25,1,4,'Счастье всех людей','65 мин'),(25,1,5,'Вечная память','72 мин');
