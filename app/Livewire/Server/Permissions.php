<?php

namespace App\Livewire\Server;

use App\Models\Server;
use App\Livewire\Project\ResourcePermissionManager;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class Permissions extends ResourcePermissionManager
{
    use AuthorizesRequests;

    public Server $server;

    public function mount()
    {
        // Call parent mount which loads resource from route
        parent::mount();
        
        // Set server property for the view
        $this->server = $this->resource;
    }

    public function render()
    {
        return view('livewire.server.permissions', [
            'server' => $this->server,
        ]);
    }
}
