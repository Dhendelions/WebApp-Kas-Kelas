<?php

namespace App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Interactive preview of KasKelas design foundation, tokens, and mobile-first components.
 */
#[Layout('components.layouts.app')]
#[Title('KasKelas — Design Foundation')]
class DesignFoundationShowcase extends Component
{
    public string $bottomTab = 'home';

    public string $groupTab = 'chat';

    public string $filterType = 'all';

    public function setBottomTab(string $tab): void
    {
        if (in_array($tab, ['home', 'notifications', 'settings'], true)) {
            $this->bottomTab = $tab;
        }
    }

    public function setGroupTab(string $tab): void
    {
        if (in_array($tab, ['chat', 'finance', 'transactions', 'members'], true)) {
            $this->groupTab = $tab;
        }
    }

    public function setFilterType(string $filter): void
    {
        if (in_array($filter, ['all', 'income', 'expense'], true)) {
            $this->filterType = $filter;
        }
    }

    public function render()
    {
        return view('livewire.design-foundation-showcase');
    }
}
