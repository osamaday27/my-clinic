<?php
namespace App\Livewire\Pages;

use Livewire\Component;

class AppointmentsPage extends Component
{
    public function render()
    {
        return view('pages.appointments')->title(__('clinic.nav.appointments'));
    }
}
