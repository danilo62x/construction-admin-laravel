<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Task;
use App\Models\Worker;
use Illuminate\Database\Seeder;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        // Clientes
        $clients = Client::factory()->count(15)->create();

        // Equipe
        Worker::factory()->count(20)->create();

        // Obras (vinculadas a clientes)
        $projects = Project::factory()
            ->count(18)
            ->recycle($clients)
            ->create();

        // Etapas e despesas por obra
        foreach ($projects as $project) {
            // Entre 3 e 8 tarefas por projeto
            Task::factory()
                ->count(rand(3, 8))
                ->create(['project_id' => $project->id]);

            // Entre 4 e 12 despesas por projeto
            Expense::factory()
                ->count(rand(4, 12))
                ->create(['project_id' => $project->id]);
        }
    }
}
