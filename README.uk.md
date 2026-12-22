# Laravel Organizations

[English](README.md)

Членство в організаціях, ролі й прямі дозволи в межах організації, а також спільні механізми зовнішніх ключів з урахуванням ізоляції даних у Laravel 13 та PHP 8.3+.

## Встановлення

Після публікації встановіть пакет через Composer. Під час розробки можна використовувати локальний Composer-репозиторій типу path.

```bash
composer require skrynya/laravel-organizations
php artisan vendor:publish --tag=organizations-config
php artisan migrate
```

Пакет автоматично реєструє сім таблиць у чотирьох міграціях. Він не створює та не змінює таблицю користувачів основного застосунку й не реалізує глобальні ролі застосунку. Налаштована таблиця користувачів має вже існувати та використовувати первинний ключ `id` типу bigint. Назви файлів міграцій пакета забезпечують їх виконання перед міграціями інвентарю в новому застосунку Laravel. Для наявних застосунків з іншим порядком міграцій опублікуйте міграції, розмістіть їх після міграції таблиці користувачів і перед залежними таблицями та встановіть `load_migrations` у `false`. Не запускайте обидва набори міграцій одночасно.

## Налаштування

Опублікуйте `config/organizations.php`, щоб налаштувати модель і таблицю користувачів, guard автентифікації, параметр маршруту, завантаження міграцій та опційний генератор ідентифікаторів. Зробіть це перед першим запуском міграцій. За замовчуванням ідентифікатори організацій, ролей і дозволів є стандартними первинними ключами типу bigint. Для ідентифікаторів, які генерує застосунок, налаштуйте реалізацію контракту `Skrynya\Laravel\IdGenerator\Contracts\IdGenerator`. У такому разі пакет створюватиме ключі bigint без автоінкременту. Генератор має гарантувати унікальність ідентифікаторів між воркерами. Встановіть опційну реалізацію Shortflake (`composer require skrynya/laravel-shortflake:^2026.12.2`), потім налаштуйте:

```php
'id_generator' => \Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator::class,
```

Під час оновлення зі старого адаптера Organizations явно встановіть Shortflake та замініть старе ім’я класу в опублікованій конфігурації на клас пакета Shortflake, показаний вище. Перебудуйте кеш конфігурації Laravel. Старий адаптер та інтерфейс більше не постачаються; власні генератори повинні реалізувати спільний контракт IdGenerator, наведений вище.

Налаштуйте epoch, datacenter і worker ID (або резолвер ексклюзивного worker ID) у `config/shortflake.php` основного застосунку. Адаптер використовує спільний генератор Shortflake застосунку без створення окремої таблиці стану. Інші генератори ідентифікаторів і стандартний режим bigint identity також підтримуються.

Додайте трейт `Skrynya\Laravel\Organizations\Concerns\HasOrganizations` до моделі користувача основного застосунку.

## Локалізовані назви

Пакет залежить від `skrynya/laravel-translations`. Організації, ролі й дозволи підтримують його JSON-формат перекладів із мовою як ключем першого рівня та хелпери Eloquent. Назви, які використовуються для перевірки дозволів, залишаються канонічними ключами без перекладу.

```php
$organization->setTranslation('name', 'uk', 'Дім')->save();
$organization->translated_name;
$role->setTranslation('name', 'uk', 'Редактор')->save();
$permission->setTranslation('name', 'uk', 'Перегляд')->save();
$user->hasOrganizationPermission($organization, 'items.read');
```

Три таблиці пакета завжди використовують колонку `translations`. Основний застосунок може налаштувати резервну мову та опублікувати мовні ресурси пакета перекладів командою `php artisan vendor:publish --tag=translations-lang`.

### Додаткові JSON-метадані

Організації, ролі та дозволи використовують опублікований пакет `skrynya/laravel-json-extra` для своїх наявних JSON-колонок `extra`. Використовуйте його явні хелпери метаданих; звичайні правила mass assignment не змінюються.

```php
$organization->setExtraKey('ui.color', 'blue')->save();
$organization->getExtraKey('ui.color');
$organization->forgetExtraKey('ui.color')->save();
```

Метадані не використовуються для авторизації чи визначення ключів дозволів.

## Членство та дозволи

```php
use Skrynya\Laravel\Organizations\Models\Organization;
use Skrynya\Laravel\Organizations\Models\OrganizationPermission;
use Illuminate\Support\Facades\DB;

$organization = Organization::create(['name' => 'Home']);
$organization->users()->attach($user);

$role = $organization->roles()->create(['name' => 'Editor']);
$permission = OrganizationPermission::create(['name' => 'items.read']);
$role->permissions()->attach($permission);

DB::table('organization_role_user')->insert([
    'organization_id' => $organization->id,
    'user_id' => $user->id,
    'organization_role_id' => $role->id,
]);

$user->hasOrganizationPermission($organization, 'items.read');
```

Прямі призначення дозволів використовують таблицю `organization_permission_user`. Складені зовнішні ключі не дозволяють призначити роль іншої організації або надати дозволи користувачам, які не є її членами. Видалення членства скасовує призначені через нього ролі та прямі дозволи. Використовуйте політики авторизації основного застосунку для створення організацій, зміни членства, керування ролями та призначення дозволів. Пакет не реєструє публічних маршрутів запису. Глобальні дозволи застосунку мають залишатися окремими.

## Активна організація

```php
Route::get('/organizations/{organization}/items', ...)
    ->middleware(['auth', 'organization', 'organization.permission:items.read']);
```

Middleware `organization` визначає організацію за параметром маршруту, вимагає членства та встановлює об'єкт контексту `ActiveOrganization` на час запиту. Middleware дозволів вимагає цей контекст і перевіряє відповідний дозвіл. Невідомі організації та організації, членом яких користувач не є, повертають HTTP 404; недостатні дозволи повертають HTTP 403. Пакет очищає контекст після запиту. Збереження обраної організації, перемикання між організаціями та інтерфейс є відповідальністю основного застосунку.

## Моделі з належністю до організації та цілісність бази даних

Використовуйте трейт `BelongsToOrganization` у своїх моделях. Після авторизації доступу до організації явно викликайте `forOrganization($organization)`. Трейт **не додає** глобальне обмеження запитів. Контролери, сервіси, джоби та політики основного застосунку мають забезпечувати авторизацію й фільтрацію за організацією.

У міграції після оголошення первинного ключа сутності:

```php
$table->ownership();
$table->foreignId('parent_id');
$table->organizationForeign('parent_id', 'parents');
```

Макрос `ownership()` створює зовнішній ключ на організацію та складений унікальний ключ `(id, organization_id)`. Макрос `organizationForeign()` гарантує, що обидва записи належать одній організації. Макрос за замовчуванням використовує каскадне видалення. PostgreSQL підтримує дії для конкретної колонки, наприклад `'set null (parent_id)'` для необов'язкових зв'язків без очищення ідентифікатора організації. Для поліморфних зв'язків перевірку належності до організації має забезпечувати основний застосунок.

Для таблиць без колонки `id`, наприклад pivot-таблиць або таблиць ревізій, використовуй макрос лише для зовнішнього ключа:

```php
$table->unsignedBigInteger('item_id')->primary();
$table->organizationId();
$table->organizationForeign('item_id', 'items');
```

Макрос `organizationId()` додає обов'язковий bigint `organization_id` і каскадний зовнішній ключ на `organizations.id`, але не створює унікального чи складеного індексу. За потреби можна задати власну назву зовнішнього ключа: `$table->organizationId('custom_organization_fk')`. Використовуй `ownership()`, якщо таблиця має `id` і потребує складеного унікального ключа для зв'язків у межах організації.

## Тести

```bash
composer install
composer test
```

Тести пакета використовують тимчасову базу SQLite в пам'яті. Порядок залежностей міграцій PostgreSQL, складені зовнішні ключі та інтеграція Shortflake перевіряються в застосунку Skrynya.
