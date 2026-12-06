# Продакшн: https://call-yansburg.com

Сервер: VPS KVM-SSD-3-FIN VL (firstbyte), Ubuntu 24.04, IP `185.17.1.109`.
Вход только по SSH-ключу (пароль для SSH отключён), на Маке настроен короткий адрес:

```bash
ssh starter
```

## Что где работает

Всё запущено в Docker из `/opt/starter/starter-backend/deploy`:

| Сервис | Что делает |
|---|---|
| `web` | Caddy: HTTPS (сертификат Let's Encrypt получает и продлевает сам), раздаёт фронтенд, проксирует `/api`, `/docs` и `/ws` |
| `php` | RoadRunner (API), WebSocket-сервер звонков, очередь и планировщик — образ `.docker/Dockerfile_prod` |
| `mariadb`, `redis` | БД и кэш; наружу не открыты |
| `coturn` | TURN-сервер для звонков из сетей со строгим NAT: `turn.call-yansburg.com:3478` |

Код: `/opt/starter/starter-backend` и `/opt/starter/starter-frontend` — клоны репозиториев с GitHub.
Настройки и секреты: `/opt/starter/starter-backend/deploy/.env` (в git не попадает, шаблон — `.env.example`).

`php` читает `deploy/.env` только при создании контейнера: после правки нужен
`docker compose up -d php` (пересоздаёт контейнер), `docker compose restart php` новых значений
не увидит. `backup.sh` и `restore.sh` читают `.env` сами при каждом запуске.

Открытые порты (ufw): 22, 80, 443 (tcp/udp), 3478 (tcp/udp), 49160–49200/udp (медиа через TURN).

Логины TURN временные: coturn проверяет их по общему секрету `CALL_TURN_SECRET`, а API выдаёт
каждому пользователю свой логин на `CALL_TURN_TTL` секунд. Без `CALL_TURN_SECRET` в `deploy/.env`
`docker compose` откажется запускаться. Переход со старых постоянных логинов:

```bash
ssh starter
cd /opt/starter/starter-backend/deploy
echo "CALL_TURN_SECRET=$(openssl rand -hex 32)" >> .env   # CALL_TURN_USERNAME/CREDENTIAL больше не нужны
```

Сделать это нужно до мёржа изменений: деплой пересоздаст coturn уже с новым секретом.

## Как вносить изменения

Прямой пуш в `main` закрыт: изменения попадают туда только через Pull Request с зелёными проверками.

```bash
git switch main && git pull
git switch -c feature/название      # ветка под задачу
# ...правки, make check...
git push -u origin feature/название
gh pr create --web                  # открыть Pull Request на GitHub
```

- На каждый Pull Request GitHub Actions запускает проверки (`.github/workflows/ci.yml`): в бэкенде
  php-cs-fixer, Rector, PHPStan и PHPUnit, во фронте oxlint, ESLint, Prettier, vue-tsc, Vitest и сборку.
- После мёржа в `main` срабатывает `.github/workflows/deploy.yml` и выкатывает изменения на сервер.
  Ход деплоя виден во вкладке Actions репозитория.
- Если задача затрагивает фронт и бэкенд, ветки в обоих репозиториях и два Pull Request; мёржить вместе.
  Деплой общий: скрипт подтягивает `main` обоих репозиториев, одновременные запуски идут по очереди.

## Деплой

`deploy/deploy.sh` подтягивает код, пересобирает образы, перезапускает контейнеры и применяет миграции.

Контейнер пересоздаётся (с обрывом соединений на пару секунд), только когда меняется его образ:
код бэкенда или фронта, зависимости, Dockerfile. Правка документации, `deploy/` (в том числе
`Caddyfile`) и `.github/` образ не меняет — они исключены из образа (`.dockerignore`), а сборка идёт
без служебных подписей (`BUILDX_NO_DEFAULT_ATTESTATIONS=1`), с которыми ID образа менялся бы при
каждой сборке. Новый `Caddyfile` применяется `caddy reload` без остановки: файл подключён в контейнер
одиночным томом, и после `git pull` запущенный контейнер видит прежний — поэтому `deploy.sh`
передаёт Caddy новый конфиг напрямую. Ошибка в конфиге — reload отказывает, работает прежний.
GitHub Actions заходит на сервер отдельным ключом (секреты `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`),
которому в `~/.ssh/authorized_keys` разрешена только эта команда. Вручную:

```bash
ssh starter /opt/starter/starter-backend/deploy/deploy.sh
```

Или кнопкой Run workflow во вкладке Actions → Deploy.

## Push-уведомления

Входящие звонки на телефон при закрытом приложении идут через Firebase Cloud Messaging. Ключ сервисного
аккаунта (Firebase → «Настройки проекта» → «Сервисные аккаунты» → «Создать закрытый ключ») — секрет,
в git его нет. Он лежит на сервере в `deploy/secrets/` и монтируется в контейнер только для чтения:

```bash
scp firebase-credentials.json starter:/opt/starter/starter-backend/deploy/secrets/
ssh starter 'chmod 600 /opt/starter/starter-backend/deploy/secrets/firebase-credentials.json && cd /opt/starter/starter-backend/deploy && docker compose up -d php'
```

Без файла push выключены, а звонок собеседнику не в сети сразу завершается как «не в сети».

## Автоперевод

Сообщения между людьми с разными языками интерфейса переводит нейросеть (`config/translation.php`,
провайдер — `TRANSLATION_PROVIDER` в `deploy/.env`). Ключ API — секрет, как ключ Firebase: в git
и в `deploy/.env` его нет, он лежит файлом в `deploy/secrets/` и монтируется в контейнер только для
чтения. API читает его в момент запроса, поэтому ключа не видно ни в `docker inspect`, ни в окружении
процессов, ни в кэше конфига. Клиентам (фронтенд, приложение) ключ не нужен и не передаётся.

Сейчас в проде работает Anthropic (Claude, модель `claude-haiku-4-5`). Без файла с ключом перевод
выключен: собеседник видит оригинал. Переводят два процесса `translation` в supervisor (отдельная
очередь, чтобы ожидание нейросети не задерживало push о звонках); не ответила — задача повторится
через 10 секунд и через минуту, после третьей неудачи остаётся оригинал. Ключ попадает в
зашифрованный ночной бэкап (раздел «Бэкапы»).

### Ключ Anthropic: получить

1. [console.anthropic.com](https://console.anthropic.com) — отдельный кабинет API; подписка
   Claude Pro на claude.ai к нему не относится. При регистрации — **Individual**.
2. **Billing** → купить кредиты (от $5). Оплата по факту, не подписка: перевод одного сообщения —
   около $0.0015, $5 хватает примерно на 3–4 тысячи переводов. Кредиты сгорают через год.
   **Auto-reload не включать**: тогда с карты списывается только то, что купили вручную, а при
   нулевом балансе Anthropic просто отклоняет запросы и чат показывает оригиналы.
3. **Settings → Limits** — месячный лимит расходов и письмо при приближении к нему. Если есть
   **Workspaces** — завести отдельный под этот сервер и ключ создавать в нём.
4. **API Keys → Create Key**. Срок действия — без срока или максимальный: когда ключ истечёт,
   перевод тихо выключится. Ключ (`sk-ant-…`) показывается один раз — нажать **Copy key** и сразу
   перейти к следующему разделу. Не отправлять его в чаты и не делать скриншот окна с ключом.

### Ключ Anthropic: подключить

Все команды — в Терминале на Маке, из любой папки (`ssh starter` уже настроен, см. начало файла).

**1. Положить ключ на сервер.** Команда молча ждёт ввода: вставить ключ (Cmd+V) и нажать Enter.
На экране ничего не появится — так и задумано: ключ не попадёт ни в историю команд на Маке и
сервере, ни в аргументы процессов.

```bash
read -rs key && printf '%s' "$key" | ssh starter 'umask 077 && cat > /opt/starter/starter-backend/deploy/secrets/anthropic-api-key && chown 33:33 /opt/starter/starter-backend/deploy/secrets/anthropic-api-key'; unset key
```

**2. Проверить ключ.** `200` — ключ принят; `401` — ключ вставлен не целиком или отозван.

```bash
ssh starter 'printf "header = \"x-api-key: %s\"\n" "$(cat /opt/starter/starter-backend/deploy/secrets/anthropic-api-key)" | curl -s -o /dev/null -w "%{http_code}\n" --config - -H "anthropic-version: 2023-06-01" https://api.anthropic.com/v1/models'
```

**3. Включить Anthropic и перезапустить API.** Нужно только при первом подключении или при переходе
с OpenAI; при замене ключа на новый достаточно `docker compose up -d php`.

```bash
ssh starter 'cd /opt/starter/starter-backend/deploy && sed -i "/^TRANSLATION_PROVIDER=/d" .env && echo "TRANSLATION_PROVIDER=anthropic" >> .env && docker compose up -d php'
```

**4. Проверить, что API его подхватил.** Ожидается `anthropic AnthropicTranslator`; `null` — файла
ключа нет или он пустой.

```bash
ssh starter 'cd /opt/starter/starter-backend/deploy && docker compose exec -T php php artisan tinker --execute="echo config(\"translation.provider\"), \" \", class_basename(app(App\\Services\\Translation\\TranslatorFactory::class)->make() ?? \"null\");"'
```

После этого сообщения между собеседниками с разными языками интерфейса переводятся — и на сайте,
и в приложении; на клиентах ничего менять не нужно.

### Сменить ключ или аккаунт

1. Создать новый ключ (раздел «Ключ Anthropic: получить»).
2. Шаги 1, 2 и `ssh starter 'cd /opt/starter/starter-backend/deploy && docker compose up -d php'`.
3. Старый ключ удалить в консоли: **API Keys** → ключ → **Delete**.

Утёк ключ — то же самое, но сначала удалить старый в консоли.

### OpenAI вместо Anthropic

Ключ — на [platform.openai.com](https://platform.openai.com): Projects → новый проект → API keys →
Restricted, доступ только к Model capabilities (Chat completions / Responses); в Limits — месячный
бюджет. Подключение — те же шаги с файлом `openai-api-key` вместо `anthropic-api-key` и
`TRANSLATION_PROVIDER=openai`; модель — `gpt-4o-mini`.

## VPN в приложении

В мобильном приложении есть встроенный VPN-клиент — ядро Xray прямо в приложении. Сервер VPN — отдельный
Xray на этом же сервере (`/opt/vpn`, контейнер `vpn-xray`): входы VLESS + Reality, маскировка под
`www.samsung.com`. Бэкенд только раздаёт приложению **профили** и решает, кому VPN виден.

Профиль — одно из двух, и меняется без обновления приложения:

- **ссылка** `vless://`, `vmess://` (VMessAEAD `vmess://uuid@host:port?…`; старый `vmess://BASE64` ядро не
  понимает), `trojan://`, `ss://` (Shadowsocks, SIP002), `hysteria2://` (`hy2://`), `socks://` — её разбирает
  ядро на телефоне; транспорт любой из tcp, xhttp, ws, grpc, httpupgrade, kcp,
  защита reality или tls;
- **JSON исходящих Xray** — `{"outbounds": [ … ]}` или один outbound — применяется как есть, первый
  исходящий получает тег `proxy`, остальные — вспомогательные (например, `freedom` с `fragment` для
  `dialerProxy`). Это для того, чего нет в ссылках.

Приложение берёт список при каждом открытии экрана VPN; кнопка «Перебрать по очереди» проверяет профили
сверху вниз (по `position`) и включает первый, который ответил. Если бэкенд недоступен (заблокирован,
лежит), приложение показывает список, полученный в прошлый раз (он хранится в Android Keystore) — VPN
включается и без связи с бэкендом, а после включения список обновится. Поэтому **профили лучше держать
заранее разные** (порты, транспорты, маскировка, а со временем и серверы): перебор найдёт рабочий сам.

### Профили и доступ (бэкенд)

```bash
ssh starter
cd /opt/starter/starter-backend/deploy
docker compose exec php php artisan vpn:profiles                                  # список (ключи не показываются)
docker compose exec php php artisan vpn:profile:add "Основной · TCP" --position=1  # ссылку или JSON спросит скрыто
docker compose exec -T php php artisan vpn:profile:add "Запасной" --stdin < profile.json  # многострочный JSON
docker compose exec php php artisan vpn:profile:edit 1 --uri                      # новая ссылка (скрыто)
docker compose exec php php artisan vpn:profile:edit 1 --name="Запасной" --position=2
docker compose exec php php artisan vpn:profile:edit 1 --disable                  # спрятать, не удаляя (--enable)
docker compose exec php php artisan vpn:profile:remove 1
docker compose exec php php artisan vpn:access mama@example.com                   # выдать (id или email)
docker compose exec php php artisan vpn:access mama@example.com --revoke          # забрать
docker compose exec php php artisan vpn:access                                    # у кого есть
```

Выдавать и забирать VPN можно и на сайте: администратору в профиле видна ссылка «Администрирование». Там же —
поиск по нику, email и имени, блокировка (человек выходит на всех устройствах, его данные остаются) и сброс пароля
(временный пароль показывается один раз). Администратор — галочка `users.is_root`; её меняют только прямо в базе
(ни сайт, ни API, ни команды этого не умеют). Администратора нельзя заблокировать или сбросить ему пароль:

```bash
docker compose exec mariadb sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" \
  -e "UPDATE users SET is_root = 1 WHERE id = 128"'   # 0 — снять; SELECT id, name FROM users WHERE is_root — кто сейчас
```

Блокировку тоже можно снять руками (`UPDATE users SET is_banned = 0 WHERE id = …`). Ставить её лучше через сайт:
галочка, поставленная в базе, закрывает API, но открытые вкладки и push на телефон остаются до переподключения.

Ссылки хранятся в базе зашифрованными (`APP_KEY`). Бэкенд проверяет только форму (схема, адрес, порт,
ключ; у JSON — `protocol` у каждого исходящего); целиком профиль проверяет ядро, когда приложение
проверяет сервер, — профиль, который ядро не поняло, в приложении отмечается «не отвечает» и пропускается.

### Сервер VPN: `deploy/vpn.py`

Входы сервера VPN меняет `deploy/vpn.py` (Python, без зависимостей). Каждое изменение: проверка нового
конфига `xray run -test` тем же образом, что у `vpn-xray` (не прошла — ничего не меняется), бэкап в
`/opt/vpn/backup-<время>/`, правило ufw, перезапуск `vpn-xray` (у подключённых связь моргнёт на 1–2
секунды). Если Xray после перезапуска не поднялся, скрипт сам возвращает прежний конфиг и правила ufw.
`--dry-run` — только проверить. `vpn-xray` работает в сети хоста (`network_mode: host`), поэтому новый
порт виден снаружи сразу после правила ufw.

```bash
ssh starter
cd /opt/starter/starter-backend/deploy
python3 vpn.py list                                             # входы: порт, транспорт, маскировка
python3 vpn.py add tcp-8443 --port 8443 --network tcp --sni www.microsoft.com   # новый вход
python3 vpn.py add xhttp-9443 --port 9443 --network xhttp       # XHTTP: путь генерируется сам
python3 vpn.py set tcp --sni www.microsoft.com                  # сменить маскировку входа
python3 vpn.py set tcp --port 8880                              # сменить порт
python3 vpn.py remove tcp-8443
python3 vpn.py check tcp                                        # работает ли вход: страница через него
python3 vpn.py check-sni www.microsoft.com                      # отвечает ли сайт для маскировки
# ссылка для приложения печатает ключ — только через pipe прямо в бэкенд:
python3 vpn.py link tcp-8443 | docker compose exec -T php php artisan vpn:profile:add "Запасной · 8443" --position=3 --stdin
python3 vpn.py link tcp | docker compose exec -T php php artisan vpn:profile:edit 3 --uri --stdin
```

Входы — VLESS + Reality, ключ Reality общий (`/opt/vpn/keys.json`), пользователи — все из
`/opt/vpn/users.json` (`friend01…10` и общий ключ приложения `kolyansburg-app`). Другие протоколы
(Trojan, Shadowsocks, VLESS + WebSocket за CDN) скрипт не заводит: их inbound пишется в
`/opt/vpn/config.json` руками по документации Xray, проверяется
`docker run --rm -v /opt/vpn/config.json:/c.json:ro ghcr.io/xtls/xray-core:latest run -test -c /c.json`,
порт открывается `ufw allow ПОРТ/tcp comment "vpn …"`, затем `docker restart vpn-xray`, а ссылка на него
добавляется `vpn:profile:add`.

### Новый сервер VPN

Чистая машина с Ubuntu/Debian и root по SSH (лучше вне России и не тот же хостер, что основной сервер).
На отдельном сервере 443 свободен — Reality на нём заметно незаметнее нестандартных портов.

```bash
# 1. С Мака: ключ для входа без пароля (спросит пароль root один раз)
ssh-copy-id root@НОВЫЙ_IP
# 2. Docker, Python и скрипт
ssh root@НОВЫЙ_IP 'apt-get update -qq && apt-get install -y -qq docker.io docker-compose-v2 python3'
scp deploy/vpn.py root@НОВЫЙ_IP:/root/vpn.py
# 3. Сервер VPN: ключи Reality, ключ приложения, входы tcp (443) и xhttp (2053), контейнер, ufw
ssh root@НОВЫЙ_IP 'python3 /root/vpn.py init --host НОВЫЙ_IP --dry-run && python3 /root/vpn.py init --host НОВЫЙ_IP'
ssh root@НОВЫЙ_IP 'python3 /root/vpn.py check tcp && python3 /root/vpn.py check xhttp'
# 4. Профили в приложение — ссылки идут через pipe прямо в бэкенд, на экран не попадают
ssh root@НОВЫЙ_IP 'python3 /root/vpn.py link tcp' | ssh starter 'cd /opt/starter/starter-backend/deploy && docker compose exec -T php php artisan vpn:profile:add "Сервер 2 · TCP" --position=0 --stdin'
ssh root@НОВЫЙ_IP 'python3 /root/vpn.py link xhttp' | ssh starter 'cd /opt/starter/starter-backend/deploy && docker compose exec -T php php artisan vpn:profile:add "Сервер 2 · XHTTP" --position=0 --stdin'
```

`init` откажется, если `/opt/vpn` уже настроен или порт занят; если Xray не поднялся, убирает всё
созданное. Ключ приложения на новом сервере свой (новый UUID) — он попадает только в ссылки профилей.
Дальше этим сервером управляют те же `vpn.py list/add/set/remove/check/link`, запущенные на нём.

### Если жалуются, что VPN не подключается

1. Спросить, что пишет экран VPN после «Перебрать по очереди»: у каждого сервера будет «не отвечает» или
   время ответа. «Нет связи с сервером приложения» — бэкенд недоступен, человек на сохранённом списке.
2. Проверить входы с самого сервера: `python3 vpn.py check tcp`, `python3 vpn.py check xhttp`. Работают —
   значит, сервер жив, а режут дорогу до него из России; не работают — чинить сервер.
3. Добавить вход с другим портом и/или маскировкой и сразу выдать его приложению — две команды:
   ```bash
   python3 vpn.py add tcp-8443 --port 8443 --network tcp --sni www.microsoft.com
   python3 vpn.py link tcp-8443 | docker compose exec -T php php artisan vpn:profile:add "Запасной · 8443" --position=0 --stdin
   ```
   Новый профиль встанет первым, если его `--position` меньше, чем у остальных (порядок — в
   `vpn:profiles`; при равных выше тот, что добавлен раньше, поэтому основные профили держите с 1).
   Человеку достаточно открыть экран VPN и нажать «Перебрать по очереди» — обновлять приложение не нужно.
4. Сменить маскировку у существующего входа (`vpn.py set tcp --sni …`) и обновить ссылку профиля
   (`vpn.py link tcp | … vpn:profile:edit ID --uri --stdin`): старая ссылка с прежним SNI после этого не
   работает.
5. Если заблокирован сам IP сервера (не работает ни один вход, ни сайт), помогут только профили на другом
   сервере — «Новый сервер VPN» выше. Приложение, у которого бэкенд недоступен, увидит новые профили, как
   только подключится через любой рабочий профиль из сохранённого списка. Поэтому держать запасной
   сервер в списке стоит заранее.
6. Готовая ссылка от другого VPN (`vless://`, `trojan://`, `ss://`, `vmess://`, `hysteria2://`):
   `docker compose exec php php artisan vpn:profile:add "Название" --position=0` — ссылку спросит скрыто.
7. Нерабочие профили спрятать: `vpn:profiles` → `vpn:profile:edit ID --disable`.

Reality не любит нестандартные порты (Xray предупреждает: порт не 443 повышает шанс блокировки), а 443 на
этом сервере занят сайтом. Отдельный сервер VPN снимает и это ограничение.

## Приложение для Android: APK и обновления

Caddy раздаёт папку `/opt/starter/downloads` по адресу `https://{сайт}/downloads/`: там лежат APK
(`kolyansburg-0.2.1.apk`) и `latest.json` — номер последней версии. Приложение (начиная с 0.2.1) при
запуске и при возврате в него читает `latest.json` и, если версия новее, предлагает «Обновить»: скачивает
APK и открывает установщик Android (человек жмёт «Установить»; в первый раз Android попросит разрешить
установку из приложения). Сайт показывает ссылку «Скачать приложение для Android» на входе и регистрации.

Выпустить новую версию — из `starter-mobile`:

```bash
# 1. поднять "version" в package.json (versionCode растёт сам: 0.2.1 → 201)
make apk-release                          # dist/starter-<версия>.apk
make publish-apk NOTES="Что нового"       # APK на сервер, затем latest.json (атомарно)
```

Скрипт проверяет, что в APK та же версия, что объявляется, и оставляет на сервере три последних APK.
Обновление ставится только поверх приложения с той же подписью. С 0.2.2 APK подписывается своим ключом
Kolyansburg (`~/.kolyansburg` на Маке разработчика, см. `starter-mobile/ARCHITECTURE.md`, раздел 11); его
резервная копия обязательна — потеряв ключ, придётся всем удалить приложение и поставить заново.

## Бэкапы

Каждый день в 03:30 (время сервера, UTC) `deploy/backup.sh` делает две копии:

1. **База и настройки.** Всё, чего нет в git, — дамп БД, `deploy/.env`, ключи Firebase и нейросети — в одном
   архиве, зашифрованном [age](https://age-encryption.org). Архив кладётся в `/var/backups/starter/`
   (хранятся последние 14 дней) и приходит в Telegram.
2. **Файлы чатов** — в Cloudflare R2, зашифрованными (раздел «Файлы чатов»). В подписи к архиву
   в Telegram видно, сколько файлов в R2, или «ОШИБКА», если копия не удалась.

Архива и R2 достаточно, чтобы поднять всё на новом сервере (раздел «Переезд на новый сервер»).
Расписание — `/etc/cron.d/starter-backup` (ставится командой `./backup.sh --install`),
журнал — `/var/log/starter-backup.log`.

Настройки в `deploy/.env`:

- `BACKUP_AGE_RECIPIENT` — открытый ключ `age1…`. Им можно только зашифровать, поэтому даже со
  взломанного сервера старые бэкапы не прочитать.
- `ADMIN_TELEGRAM_BOT_TOKEN`, `ADMIN_TELEGRAM_CHAT_ID` — бот и чат, куда приходят копии (и
  предупреждение, что место для файлов чатов кончается).

Ключи на Маке (`~/.config/starter/`, у всех права `600`), копии — в менеджере паролей:

| Файл | Зачем |
|---|---|
| `backup-age-key.txt` | Секретный ключ age: без него архивы не расшифровать. На сервере его нет и быть не должно. Потерять его — потерять все бэкапы |
| `attachments-crypt.env` | Пароль шифрования файлов в R2. Есть и в `deploy/.env` (а значит, в архиве) |
| `r2.env` | Ключ доступа к бакету R2. Тоже есть в `deploy/.env` |
| `dbeaver-password.txt` | Пароль пользователя `dbeaver` (раздел «База из DBeaver») |

Восстановить с Мака (данные БД заменятся данными архива; файл — из Telegram или с сервера):

```bash
age -d -i ~/.config/starter/backup-age-key.txt ~/Downloads/starter-2026-10-03-0330.tar.gz.age \
  | ssh starter /opt/starter/starter-backend/deploy/restore.sh
```

Посмотреть, что внутри архива: `age -d -i ~/.config/starter/backup-age-key.txt файл.tar.gz.age | tar -tzv`.
Сделать бэкап вручную: `ssh starter /opt/starter/starter-backend/deploy/backup.sh`.
Сверить копию файлов в R2 с диском (ничего не меняет, в конце — `0 differences found`):
`ssh starter /opt/starter/starter-backend/deploy/backup.sh --check`.

## Файлы чатов

Фото, видео, голосовые и файлы из чатов лежат в томе `starter_attachments` (на хосте —
`docker volume inspect -f '{{ .Mountpoint }}' starter_attachments`). Один файл — до 50 МБ
(`ATTACHMENTS_MAX_FILE_BYTES`), всего — не больше 10 ГБ (`ATTACHMENTS_QUOTA_BYTES`): при 90% в
Telegram приходит предупреждение, при 100% новые файлы не принимаются. Фото, видео и голосовые
сжимает очередь `media` (процесс `media` в supervisor, ffmpeg и Imagick в образе): фото — до 2560 px
без EXIF и координат, видео — H.264 до 720p, голосовые — AAC 64 кбит/с. Отдаёт файлы Caddy по
подписанным ссылкам `/api/files/…`, подпись проверяет PHP (`/api/attachments/authorize`).

```bash
docker compose exec php php artisan attachments:usage                     # сколько занято
docker compose exec php php artisan attachments:prune --before=2026-01-01 # удалить файлы старше даты
```

Сообщения при этом остаются, пропадают только вложения. Не отправленные за сутки файлы удаляются
сами (раз в час).

Копия — в Cloudflare R2 (аккаунт `nikolasparaslovgp@gmail.com`, бесплатный тариф до 10 ГБ),
бакет `call-yansburg-files`: тот же `backup.sh` каждую ночь синхронизирует том с бакетом через
rclone. Файлы и их имена шифруются на сервере (`rclone crypt`) — в Cloudflare видна только
зашифрованная каша. Удалённые с сервера файлы ещё 30 дней лежат в корзине бакета (`trash/`), так
что случайно стёртый том не уничтожит копию следующей ночью. `restore.sh` на новом сервере
скачивает файлы обратно.

Настройки в `deploy/.env`:

- `R2_ACCOUNT_ID`, `R2_ACCESS_KEY_ID`, `R2_SECRET_ACCESS_KEY`, `R2_BUCKET` — ключ R2 (Cloudflare →
  Storage & databases → R2 Object Storage → API Tokens → Manage → Create Account API token,
  права Object Read & Write только на этот бакет). Копия — `~/.config/starter/r2.env` на Маке.
- `ATTACHMENTS_CRYPT_PASSWORD`, `ATTACHMENTS_CRYPT_SALT` — пароль шифрования. Сам `.env` лежит в
  зашифрованном бэкапе, поэтому пароль восстановится вместе с ним; копия — в
  `~/.config/starter/attachments-crypt.env` на Маке. Поменять пароль — значит перезалить всё
  заново: старая копия новым паролем не читается.

Без этих ключей `backup.sh` копирует только базу и пишет в подписи «файлы чатов в R2 не
копируются». Включить на сервере (ключи уходят через stdin, в истории команд их нет):

```bash
cat ~/.config/starter/r2.env ~/.config/starter/attachments-crypt.env \
  | ssh starter 'cd /opt/starter/starter-backend/deploy && cat >> .env && ./backup.sh --install && ./backup.sh'
```

## База из DBeaver

MariaDB слушает только `127.0.0.1:3306` на сервере, снаружи до неё не достучаться — подключение
идёт через SSH-туннель.

- Main: Host `127.0.0.1`, Port `3306`, Database `starter`, Username `dbeaver`, пароль — в
  `~/.config/starter/dbeaver-password.txt` на Маке (`pbcopy < ~/.config/starter/dbeaver-password.txt`).
- SSH: Host `call-yansburg.com`, Port `22`, User `root`, Authentication «Public Key»,
  ключ `~/.ssh/starter_server`.

У пользователя `dbeaver` полный доступ к базе `starter`: правки сразу видны на проде. Он живёт в
системной базе MariaDB и в бэкап не попадает — после переезда создать заново (этой же командой
меняется пароль):

```bash
ssh starter /opt/starter/starter-backend/deploy/dbeaver-user.sh < ~/.config/starter/dbeaver-password.txt
```

## Частые команды

```bash
ssh starter
cd /opt/starter/starter-backend/deploy

docker compose ps                         # что запущено
docker compose logs -f php                # логи API и сервера звонков
docker compose logs -f web                # логи Caddy (в том числе выпуск сертификата)
docker compose exec web tail -f /data/access-logs/access.log   # каждый запрос, дошедший до Caddy (JSON)
docker compose exec php php artisan event-log:prune               # журнал событий: удалить старше 30 дней (идёт сам раз в сутки)
docker compose exec php php artisan tinker
docker compose up -d php                  # после правки deploy/.env (restart её не перечитывает)
docker compose restart php                # просто перезапустить API, сервер звонков и очереди
```

Моковых пользователей на проде нет: сидер в `APP_ENV=production` их не создаёт. Аккаунты заводятся
через регистрацию на сайте.

Пересоздать БД с нуля (все данные пропадут, сначала сделайте бэкап — раздел «Бэкапы»):

```bash
docker compose exec php php artisan migrate:fresh --force
```

## Переезд на новый сервер

Если сервер умер или переезжаем к другому хостингу. Нужны: новый VPS на Ubuntu 24.04 (от 2 ГБ памяти)
с root-паролем, последний бэкап из Telegram и секретный ключ age. Около часа.

**1. Мак: доступ по ключу.** `НОВЫЙ_IP` — адрес нового сервера.

```bash
ssh-copy-id -i ~/.ssh/starter_server root@НОВЫЙ_IP      # спросит root-пароль от хостинга, в последний раз
sed -i '' 's/HostName .*/HostName НОВЫЙ_IP/' ~/.ssh/config   # Host starter → новый адрес
ssh starter 'echo ok'
```

**2. Сервер: защита, Docker, код.** Вход по паролю выключается, ключ деплоя GitHub Actions может
выполнить только `deploy.sh`.

```bash
ssh starter
printf 'PasswordAuthentication no\nKbdInteractiveAuthentication no\n' > /etc/ssh/sshd_config.d/00-keys-only.conf
systemctl reload ssh
apt-get update && apt-get install -y git ufw age && curl -fsSL https://get.docker.com | sh
ufw allow 22/tcp && ufw allow 80/tcp && ufw allow 443 && ufw allow 3478 && ufw allow 49160:49200/udp && ufw --force enable

mkdir -p /opt/starter && cd /opt/starter
git clone https://github.com/Nikolas-Bars/starter-backend.git
git clone https://github.com/Nikolas-Bars/starter-frontend.git
exit
```

```bash
# с Мака: ключ, которым заходит GitHub Actions
echo "command=\"/opt/starter/starter-backend/deploy/deploy.sh\",no-port-forwarding,no-X11-forwarding,no-agent-forwarding,no-pty $(cat ~/.ssh/starter_github_deploy.pub)" \
  | ssh starter 'cat >> ~/.ssh/authorized_keys'
```

**3. DNS.** В Cloudflare записи `A @` и `A turn` → `НОВЫЙ_IP`, режим «DNS only» (серое облако).
Сертификат HTTPS Caddy получит сам, как только домен начнёт указывать на новый сервер.

**4. Мак: восстановить всё из бэкапа.** `restore.sh` возьмёт из архива `deploy/.env` (с новым
`PUBLIC_IP`) и ключ Firebase, поднимет контейнеры, зальёт БД и включит ежедневный бэкап.

```bash
age -d -i ~/.config/starter/backup-age-key.txt ~/Downloads/starter-2026-10-03-0330.tar.gz.age \
  | ssh starter /opt/starter/starter-backend/deploy/restore.sh
```

**5. GitHub: отпечаток нового сервера** — иначе деплой откажется к нему подключаться.

```bash
for repo in starter-backend starter-frontend; do
  ssh-keyscan -t ed25519 call-yansburg.com 2>/dev/null | gh secret set DEPLOY_KNOWN_HOSTS -R Nikolas-Bars/$repo
done
gh workflow run deploy.yml -R Nikolas-Bars/starter-backend   # проверить деплой
```

**6. Проверить:** открывается https://call-yansburg.com, вход, звонок между двумя устройствами,
в чатах открываются старые фото, `ssh starter /opt/starter/starter-backend/deploy/backup.sh --check`
находит 0 расхождений, а `ssh starter /opt/starter/starter-backend/deploy/backup.sh` присылает бэкап
в Telegram.
Мобильное приложение ходит по домену — пересобирать его не нужно.

Без бэкапа (только код): вместо шага 4 `cp .env.example .env`, заполнить его (секреты сгенерировать
заново), положить ключ Firebase (раздел «Push-уведомления»), затем
`docker compose up -d --build --wait && docker compose exec php php artisan migrate --force && ./backup.sh --install`.
Данные пользователей и переписка в этом случае пропадут.
