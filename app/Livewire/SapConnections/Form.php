<?php

namespace App\Livewire\SapConnections;

use App\Livewire\MasterData\ResourceForm;
use App\Models\SapConnection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Form extends ResourceForm
{
    protected function model(): string
    {
        return SapConnection::class;
    }

    protected function singular(): string
    {
        return 'SAP connection';
    }

    protected function routeName(): string
    {
        return 'app.sap-connections';
    }

    private const PORTS = ['mysql' => 3306, 'sqlsrv' => 1433, 'hana' => 30015];

    protected function sections(): array
    {
        return ['details' => ['title' => 'Connection Details']];
    }

    protected function fields(): array
    {
        $text = ['type' => 'text', 'section' => 'details'];

        return [
            'name' => [...$text, 'label' => 'Name', 'rules' => ['required', 'string', 'max:255', Rule::unique('sap_connections', 'name')->ignore($this->editing?->getKey())]],
            'driver' => [
                'label' => 'Driver', 'type' => 'select', 'section' => 'details', 'live' => true, 'default' => 'mysql',
                'options' => ['mysql' => 'MySQL / MariaDB', 'sqlsrv' => 'SQL Server', 'hana' => 'SAP HANA'],
                'rules' => ['required', Rule::in(array_keys(self::PORTS))],
            ],
            'host' => [...$text, 'label' => 'Host', 'rules' => ['required', 'string', 'max:255']],
            'port' => [...$text, 'label' => 'Port', 'type' => 'number', 'default' => self::PORTS['mysql'], 'rules' => ['required', 'integer', 'between:1,65535']],
            'database' => [...$text, 'label' => 'Database', 'rules' => ['nullable', 'string', 'max:255']],
            'username' => [...$text, 'label' => 'Username', 'rules' => ['required', 'string', 'max:255']],
            'password' => [...$text, 'label' => 'Password', 'type' => 'password', 'rules' => ['nullable', 'string', 'max:255']],
            'is_active' => ['label' => 'Active', 'type' => 'toggle', 'section' => 'details', 'default' => false, 'rules' => ['boolean']],
        ];
    }

    public function updatedDataDriver(string $driver): void
    {
        $this->data['port'] = self::PORTS[$driver] ?? $this->data['port'];
    }

    protected function persist(array $data): Model
    {
        // A blank password keeps the stored one.
        if (blank($data['password'])) {
            unset($data['password']);
        }

        return parent::persist($data);
    }
}
