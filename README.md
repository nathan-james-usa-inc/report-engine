# General reporting engine for Laravel

[![Latest fork tag](https://img.shields.io/github/v/tag/nathan-james-usa-inc/report-engine?sort=semver&style=flat-square)](https://github.com/nathan-james-usa-inc/report-engine/tags)
[![Tests](https://github.com/nathan-james-usa-inc/report-engine/actions/workflows/run-tests.yml/badge.svg?branch=4.x)](https://github.com/nathan-james-usa-inc/report-engine/actions/workflows/run-tests.yml?query=branch%3A4.x)
[![Code style](https://github.com/nathan-james-usa-inc/report-engine/actions/workflows/php-cs-fixer.yml/badge.svg?branch=4.x)](https://github.com/nathan-james-usa-inc/report-engine/actions/workflows/php-cs-fixer.yml?query=branch%3A4.x)

General reporting engine for Laravel

## Installation

Report Engine 4 requires PHP 8.1 or later in the PHP 8 series, Laravel 9–13, and Sidekick 5.

Add the Report Engine and Sidekick forks to the application's Composer repositories before installing the package.

```bash
composer config repositories.report-engine vcs https://github.com/nathan-james-usa-inc/report-engine
composer config repositories.sidekick vcs https://github.com/nathan-james-usa-inc/sidekick
composer require "always-open/report-engine:^4.0"
```

If your application already requires Sidekick, update its Sidekick constraint to `^5.0` in the same dependency update.
Reports that use the `Dollar` type require the PHP Intl extension.

## Usage

### Create a report

Create a report that extends the ReportBase. Within this class you will define the query to fetch the data as well as 
the columns which will be output.

```php
<?php

namespace App\Reports\User;

use App\Models\User;
use AlwaysOpen\ReportEngine\BaseFeatures\Data\Types\Text;
use AlwaysOpen\ReportEngine\ReportBase;
use Illuminate\Database\Query\Builder;

class UserReport extends ReportBase
{
    protected $autoloadInitialData = true;

    /**
     * @return string
     */
    public function title(): string
    {
        return 'User Maintenance';
    }

    /**
     * @return string
     */
    public function description(): string
    {
        return 'List of all users within the system';
    }

    /**
     * @return Builder
     */
    public function baseQuery(): Builder
    {
        return User::toBase()
            ->select([
                'id',
                'email',
                'name',
            ]);
    }

    /**
     * @return array
     */
    public function availableColumns(): array
    {
        return [
            'name' => [
                'label'      => 'Name',
                'filterable' => true,
                'type'       => new Text(),
            ],
            'email' => [
                'label'      => 'Email',
                'filterable' => true,
                'type'       => new Text(),
            ],
        ];
    }
}

```

### Create a controller

Create a controller to output the report
```php
<?php

namespace App\Http\Controllers;

use App\Reports\User\UserReport;

class UserController extends Controller
{
    /**
     * @return UserReport
     */
    public function index() : UserReport
    {
        return app(UserReport::class);
    }
}
```

### Create a route

When creating a route ensure you include `multiformat` as this will handle things like `.sql` and `.json` endpoint calls.

```php
<?php

use App\Http\Controllers\UserController;

Route::get('users', [UserController::class, 'index'])
    ->multiformat();
```

#### Routes

Multiformat adds handling multiple formats to the url which can give the following output building upon the above 
examples.

This will output an HTML page that will contain a tabulator table and make ajax requests to get the data needed.
```
{{ base_url }}/users
```

This will output a JSON payload of the data
```
{{ base_url }}/users.json
```

This will output the entire SQL query, useful for debugging
```
{{ base_url }}/users.sql
```

This will return the output of the explain command for the query, useful for debugging
```
{{ base_url }}/users.explain
```

Reports that use the `Exportable` trait also support `.csv` and `.xlsx` downloads. XLSX stores formatted strings as
text and keeps numeric values from export formatters as numbers. CSV prefixes formula-like text with a tab inside the
quoted field. The tab remains part of the CSV data, so use XLSX when exact text values are required.

## Filters
Here are the possible filters for the default types. To build a filter follow this format:
```javascript
let filterParams = new URLSearchParams();
let filterName = 'name'
let action = 'equals'
let value = 'bob'
filterParams.append('filters['+filterName+']['+action+']', value)
```

### DateTime
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### Decimal
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### Dollar
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### Enum
- equals

### Html
- contains
- does_not_contain

### Integer
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### NullableDecimal
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- is_empty
- is_not_empty
- less_than
- less_than_or_equal

### NullableInteger
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- is_empty
- is_not_empty
- less_than
- less_than_or_equal

### Number
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### NumericHtml
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### Percentage
- does_not_equal
- equals
- greater_than
- greater_than_or_equal
- less_than
- less_than_or_equal

### Text
- contains
- does_not_contain
- does_not_equal
- equals

### Url
- contains
- does_not_contain

### YesNo
- is_true
- is_false

### YesNoShort
- is_true
- is_false


## Testing

```bash
composer test
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](.github/CONTRIBUTING.md) for details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [AlwaysOpen](https://github.com/always-open)
- [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
