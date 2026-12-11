<?php

declare(strict_types=1);

namespace Boeq\Uat\Components;

use Boeq\Uat\Contracts\Access\ResolvesTester;
use Boeq\Uat\Contracts\Scenarios\ListsScenariosForTester;
use Boeq\Uat\Data\ScenarioProgressData;
use Boeq\Uat\Enums\Position;
use Boeq\Uat\Models\Session;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

class Bubble extends Component
{
    protected ?Session $session = null;

    /** @var Collection<int, ScenarioProgressData> */
    protected Collection $scenarioList;

    public function __construct(
        protected Guard $guard,
        protected ResolvesTester $tester,
        protected ListsScenariosForTester $scenarios,
    ) {}

    #[\Override]
    public function shouldRender(): bool
    {
        $tester = $this->tester->resolve($this->guard->user());

        if ($tester === null) {
            return false;
        }

        $this->session = Session::query()->inProgressBy($tester)->first();

        if ($this->session instanceof Session) {
            return true;
        }

        $this->scenarioList = $this->scenarios->list($tester);

        return $this->scenarioList->contains(fn (ScenarioProgressData $progress): bool => ! $progress->isFinished());
    }

    #[\Override]
    public function render(): View
    {
        return view('uat::components.bubble', [
            'position' => Position::from(config()->string('uat.bubble.position')),
            'screen' => $this->session instanceof Session
                ? view('uat::screens.session', ['session' => $this->session, 'openStep' => $this->session->currentStep()])
                : view('uat::screens.scenarios', ['scenarios' => $this->scenarioList]),
        ]);
    }
}
