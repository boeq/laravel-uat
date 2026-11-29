<a href="https://boeq.ai">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/header-dark.png">
    <img src=".github/assets/header-light.png" alt="laravel-uat by boeq: user acceptance tests in your Laravel application" width="100%">
  </picture>
</a>

# laravel-uat

laravel-uat adds a test bubble to your Laravel application. A tester opens the bubble, selects a scenario and does the steps on the real pages. For each step, the tester accepts it or writes feedback.

You or your AI agent write the scenarios and read the results through an API. The package includes a skill that tells the agent how to do this.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/assets/screenshot-session-dark.png">
  <img src=".github/assets/screenshot-session-light.png" alt="The bubble on a page of the application. It shows the first step of a scenario, with the instruction, the expected result and the two verdicts." width="100%">
</picture>

<p>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/screenshot-list-dark.png">
    <img src=".github/assets/screenshot-list-light.png" alt="The list of scenarios in the bubble. Each scenario shows the number of steps and the status of the tester." width="32%">
  </picture>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/screenshot-feedback-dark.png">
    <img src=".github/assets/screenshot-feedback-light.png" alt="The feedback form of a step. The tester writes what went wrong." width="32%">
  </picture>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/screenshot-completed-dark.png">
    <img src=".github/assets/screenshot-completed-light.png" alt="The list after the tester completed a scenario. A link below the list shows the completed scenario." width="32%">
  </picture>
</p>

## Installation

You must have PHP 8.4+, Laravel 12 or 13, and Tailwind CSS 3.4+.

```bash
composer require boeq/laravel-uat
php artisan migrate
```

Add the `TestsFeatures` contract to your user model. Only users that pass `canTestFeatures` see the bubble.

```php
use Boeq\Uat\Concerns\TestsAllScenarios;
use Boeq\Uat\Contracts\TestsFeatures;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable implements TestsFeatures
{
    use TestsAllScenarios;

    public function canTestFeatures(): bool
    {
        return $this->is_admin;
    }
}
```

The `TestsAllScenarios` trait gives each tester all active scenarios. For a different rule, write `canTestScenario(Scenario $scenario): bool` yourself.

Put the bubble in your layout, immediately before `</body>`. For Inertia, put it in the root Blade template, after `@inertia`.

```blade
<x-uat::bubble />
```

Tell Tailwind to read the package files:

```css
/* Tailwind 4 */
@source '../../vendor/boeq/laravel-uat/resources/views';
@source '../../vendor/boeq/laravel-uat/config';
```

```js
// Tailwind 3, tailwind.config.js
content: [
    './vendor/boeq/laravel-uat/resources/views/**/*.blade.php',
    './vendor/boeq/laravel-uat/config/*.php',
],
```

## The API

Make a token. Without `--write`, the token can only read.

```bash
php artisan uat:create-token "Agent" --write
php artisan uat:revoke-token "Agent"
```

The API is at `/api/uat/v1`. Send the token as `Authorization: Bearer <token>`. For all endpoints, refer to the [API reference](resources/boost/skills/uat-scenarios/references/api.md).

## The agent skill

The skill tells your agent how to write scenarios, translate them and use the feedback. [Laravel Boost](https://github.com/laravel/boost) offers the skill on `boost:install`. Without Boost, publish it:

```bash
php artisan vendor:publish --provider="Boeq\Uat\ServiceProvider" --tag="uat-skill"
```

Give the agent these two environment variables:

```bash
UAT_API_URL=https://staging.example.com/api/uat/v1
UAT_API_TOKEN=...
```

## Configuration

```bash
php artisan vendor:publish --provider="Boeq\Uat\ServiceProvider" --tag="config"
```

In `config/uat.php` you set the languages, the bubble position and colours, and the route prefixes. Set `UAT_ENABLED=false` or `UAT_API_ENABLED=false` to stop the bubble or the API for an environment.

## Customization

- **Events.** The package sends `SessionStartedEvent`, `SessionCompletedEvent`, `FeedbackSubmittedEvent` and `FeedbackResolvedEvent`.
- **Actions.** Each action has a contract. Bind your own class to the contract in a service provider.
- **Views and text.** Publish them with the `views` and `lang` tags. Publish all views or none, because the views change between releases.

## Development

```bash
composer quality    # code style, static analysis, tests and Rector
composer serve      # a demo application with an example scenario
```

The demo logs you in as a tester. The API token of the demo is `demo-token`.

Refer to [CONTRIBUTING](.github/CONTRIBUTING.md) and the [security policy](../../security/policy).

## Credits

- [Vincent Boon](https://github.com/VincentBean)
- [All contributors](../../contributors)

## License

MIT. Refer to [LICENSE.md](LICENSE.md).

<a href="https://boeq.ai">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/footer-dark.png">
    <img src=".github/assets/footer-light.png" alt="Built by boeq. boeq.ai" width="100%">
  </picture>
</a>
