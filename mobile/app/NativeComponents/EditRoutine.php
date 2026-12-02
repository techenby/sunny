<?php

namespace App\NativeComponents;

use App\Concerns\ChecksSunnySync;
use App\Concerns\ManagesRoutineForm;
use App\Enums\RoutineFrequency;
use App\Enums\TimeOfDay;
use App\Layouts\HidesTabBar;
use App\Models\Routine;
use Illuminate\View\View;
use Native\Mobile\Attributes\Computed;

class EditRoutine extends Component implements HidesTabBar
{
    use ChecksSunnySync;
    use ManagesRoutineForm;

    public function mount(): void
    {
        if ($this->routine !== null) {
            $this->fillFromRoutine($this->routine);
        }
    }

    /**
     * @return array{id: int, team_id: int, user_id: int|null, name: string, time_of_day: TimeOfDay, frequency: RoutineFrequency, weekdays: list<int>|null, day_of_month: int|null, starts_on: string|null, is_active: bool, summary: string}|null
     */
    #[Computed]
    public function routine(): ?array
    {
        return Routines::find((int) $this->param('id'));
    }

    public function save(): void
    {
        if ($this->routine === null) {
            $this->error = 'This record could not be found.';

            return;
        }

        $this->error = $this->validationError();

        if ($this->error !== '') {
            return;
        }

        $this->saveRecord(Routine::class, [...$this->routinePayload(), ...$this->ownerPayload(creating: false)], $this->routine['id']);
    }

    public function render(): View
    {
        return view('native.edit-routine');
    }
}
