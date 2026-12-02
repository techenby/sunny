<?php

namespace App\NativeComponents;

use App\Concerns\ChecksSunnySync;
use App\Concerns\ManagesListForm;
use App\Layouts\HidesTabBar;
use App\Models\Checklist;
use Illuminate\View\View;

class CreateList extends Component implements HidesTabBar
{
    use ChecksSunnySync;
    use ManagesListForm;

    public function mount(): void
    {
        $this->initializeTeam();
    }

    public function save(): void
    {
        $this->error = $this->validationError();

        if ($this->error !== '') {
            return;
        }

        $this->saveRecord(Checklist::class, [...$this->listPayload(), ...$this->ownerPayload(creating: true)]);
    }

    public function render(): View
    {
        return view('native.create-list');
    }
}
