EcoCity — инструкция для эксперта

ОКРУЖЕНИЕ
PHP 8.2+ (расширения pdo_mysql, mbstring, xml, curl, gd с WebP, fileinfo), Composer 2, MySQL 8.0.

УСТАНОВКА
1. git config core.hooksPath .githooks
2. mysql -u root -e "CREATE DATABASE ecocity; CREATE DATABASE ecocity_test;"
3. cd ecocity
4. composer install
5. cp .env.example .env     (при необходимости изменить DB_USERNAME, DB_PASSWORD)
6. php artisan key:generate
7. php artisan migrate:fresh --seed
8. php artisan storage:link
9. php artisan serve        -> http://localhost:8000

ФОНОВЫЕ ПРОЦЕССЫ (в отдельных терминалах)
php artisan schedule:work   закрытие регистрации по сроку
php artisan queue:work      письма об отмене мероприятий
Письма пишутся в storage/logs/laravel.log (MAIL_MAILER=log).

ТЕСТЫ
php artisan test            (база ecocity_test, настройки в phpunit.xml)

НАГРУЗОЧНЫЕ ДАННЫЕ
php artisan db:seed --class=LoadTestSeeder

ДЕМОНСТРАЦИОННЫЕ УЧЁТНЫЕ ЗАПИСИ
admin@ecocity.wsk  / adminpass    Администратор EcoCity
admin2@ecocity.wsk / adminpass2   Второй администратор
user01@ecocity.wsk / userpass1   Айдар Сапаров — Зелёный патруль, капитан
user02@ecocity.wsk / userpass1   Алия Нурланова — Зелёный патруль
user03@ecocity.wsk / userpass1   Данияр Ахметов — Зелёный патруль
user04@ecocity.wsk / userpass1   Мадина Касымова — Зелёный патруль
user05@ecocity.wsk / userpass1   Ерлан Жумабеков — Зелёный патруль
user06@ecocity.wsk / userpass1   Анна Ким — Чистый берег, капитан
user07@ecocity.wsk / userpass1   Тимур Оспанов — Чистый берег
user08@ecocity.wsk / userpass1   Дина Сеитова — Чистый берег
user09@ecocity.wsk / userpass1   Руслан Исаев — Чистый берег
user10@ecocity.wsk / userpass1   Жанна Абенова — Чистый берег
user11@ecocity.wsk / userpass1   Арман Тулегенов — Чистый берег
user12@ecocity.wsk / userpass1   Ольга Петрова — Чистый берег
user13@ecocity.wsk / userpass1   Нурсултан Беков — Эко-десант, капитан
user14@ecocity.wsk / userpass1   Камила Ержанова — Эко-десант
user15@ecocity.wsk / userpass1   Максим Волков — Эко-десант
user16@ecocity.wsk / userpass1   Асель Муканова — Эко-десант
user17@ecocity.wsk / userpass1   Илья Смирнов — Эко-десант
user18@ecocity.wsk / userpass1   Гульнара Садыкова — Эко-десант
user19@ecocity.wsk / userpass1   Санжар Омаров — Эко-десант
user20@ecocity.wsk / userpass1   Инкар Байжанова — Эко-десант
user21@ecocity.wsk / userpass1   Артём Ли — Листопад, капитан
user22@ecocity.wsk / userpass1   Салтанат Кенжеева — Листопад
user23@ecocity.wsk / userpass1   Бауыржан Алиев — Листопад
user24@ecocity.wsk / userpass1   Мария Иванова — Городские садовники, капитан
user25@ecocity.wsk / userpass1   Олжас Рахимов — Городские садовники
user26@ecocity.wsk / userpass1   Томирис Есенова — Одиночка, капитан
user27@ecocity.wsk / userpass1   Дмитрий Орлов
user28@ecocity.wsk / userpass1   Айгерим Султанова
user29@ecocity.wsk / userpass1   Ермек Досанов
user30@ecocity.wsk / userpass1   Виктор Павлов (заблокирован)

Приглашения: /invite/TESTINVITE0000000000000000000000000000001 (действует), ...002 (просрочено).

ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
- composer.lock в архиве отсутствует: он создаётся при первом composer install, после чего его нужно закоммитить.
- Даты в db/ecocity.sql зафиксированы на момент создания дампа. Для проверки используйте migrate:fresh --seed.
- Письма не отправляются по SMTP, только пишутся в лог.

МАРШРУТЫ

  GET|HEAD  / ............................................ SiteController@home
  GET|HEAD  about ....................................... SiteController@about
  GET|HEAD  applications ................ VolunteerApplicationController@index
  POST      applications/{application}/approve VolunteerApplicationController…
  POST      applications/{application}/reject VolunteerApplicationController@…
  GET|HEAD  audit ...................................... AuditController@index
  GET|HEAD  events ..................................... EventController@index
  POST      events ..................................... EventController@store
  GET|HEAD  events/new ................................ EventController@create
  PUT       events/{event} ............................ EventController@update
  DELETE    events/{event} ........................... EventController@destroy
  GET|HEAD  events/{event} .............................. EventController@show
  POST      events/{event}/attendance ............. AttendanceController@store
  GET|HEAD  events/{event}/edit ......................... EventController@edit
  POST      events/{event}/registrations ... EventRegistrationController@store
  POST      events/{event}/status ..................... EventController@status
  POST      events/{event}/waitlist ..... EventRegistrationController@waitlist
  GET|HEAD  invite/{token} ............................. InviteController@show
  POST      invite/{token} ........................... InviteController@accept
  GET|HEAD  login ...................................................... login
  POST      login ....................................... AuthController@login
  POST      logout ............................ logout › AuthController@logout
  GET|HEAD  notifications ....................... NotificationController@index
  POST      notifications/read-all ............ NotificationController@readAll
  POST      notifications/{id}/read .............. NotificationController@read
  GET|HEAD  profile .................... profile.show › ProfileController@show
  PUT       profile ................................. ProfileController@update
  GET|HEAD  profile/password ................................... password.edit
  PUT       profile/password .... password.update › ProfileController@password
  GET|HEAD  register ................................................ register
  POST      register ................................. AuthController@register
  DELETE    registrations/{registration} . EventRegistrationController@destroy
  POST      registrations/{registration}/exclude EventRegistrationController@…
  GET|HEAD  reports ................................... ReportController@index
  GET|HEAD  reports/events/{event} .................... ReportController@event
  GET|HEAD  reports/events/{event}.csv ............... ReportController@export
  GET|HEAD  robots.txt ................................. SiteController@robots
  GET|HEAD  sitemap.xml ............................... SiteController@sitemap
  DELETE    team-applications/{application} TeamApplicationController@destroy
  POST      team-applications/{application}/approve TeamApplicationController…
  POST      team-applications/{application}/reject TeamApplicationController@…
  GET|HEAD  teams ....................................... TeamController@index
  POST      teams ....................................... TeamController@store
  GET|HEAD  teams/new .................................. TeamController@create
  GET|HEAD  teams/{team} ................................. TeamController@show
  PUT       teams/{team} ............................... TeamController@update
  POST      teams/{team}/applications ........ TeamApplicationController@store
  PUT       teams/{team}/captain ............... TeamMemberController@transfer
  GET|HEAD  teams/{team}/edit ............................ TeamController@edit
  POST      teams/{team}/invites .................. TeamInviteController@store
  DELETE    teams/{team}/invites/{invite} ....... TeamInviteController@destroy
  POST      teams/{team}/leave .................... TeamMemberController@leave
  DELETE    teams/{team}/members/{member} ....... TeamMemberController@destroy
  GET|HEAD  users ....................................... UserController@index
  GET|HEAD  users/export.csv ........................... UserController@export
  POST      users/{user}/block .......................... UserController@block
  DELETE    users/{user}/block ........................ UserController@unblock
  GET|HEAD  volunteer ............................. VolunteerController@create
  POST      volunteer .............................. VolunteerController@store
  GET|HEAD  volunteer/thanks ...................... VolunteerController@thanks

                                                           Showing [60] routes

