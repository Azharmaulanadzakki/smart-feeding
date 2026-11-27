<?php

namespace App\Livewire\Lab;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Data Structure Laboratory')]
class DataStructureIndex extends Component
{
    public function render()
    {
        return view('livewire.lab.index', [
            'structures' => [
                [
                    'route' => 'lab.stack',
                    'title' => 'Stack',
                    'icon' => 'layers',
                    'principle' => 'LIFO',
                    'description' => 'Riwayat perubahan jadwal dan fitur Undo.',
                    'complexity' => 'push/pop O(1)',
                ],
                [
                    'route' => 'lab.queue',
                    'title' => 'Queue',
                    'icon' => 'list',
                    'principle' => 'FIFO',
                    'description' => 'Antrean perintah pemberian pakan.',
                    'complexity' => 'enqueue/dequeue O(1)',
                ],
                [
                    'route' => 'lab.linked-list',
                    'title' => 'Linked List',
                    'icon' => 'git-branch',
                    'principle' => 'Pointer',
                    'description' => 'Daftar jadwal pakan yang dinamis.',
                    'complexity' => 'insert/delete O(n)',
                ],
                [
                    'route' => 'lab.recursion',
                    'title' => 'Rekursif',
                    'icon' => 'refresh-cw',
                    'principle' => 'Base + Recursive',
                    'description' => 'Penelusuran dan penghitungan hierarki.',
                    'complexity' => 'O(n)',
                ],
                [
                    'route' => 'lab.tree',
                    'title' => 'Tree',
                    'icon' => 'network',
                    'principle' => 'Hierarki',
                    'description' => 'Peternakan → area → kolam → perangkat.',
                    'complexity' => 'traversal O(n)',
                ],
                [
                    'route' => 'lab.graph',
                    'title' => 'Graph',
                    'icon' => 'boxes',
                    'principle' => 'Adjacency List',
                    'description' => 'Pemetaan lokasi dan jalur distribusi pakan.',
                    'complexity' => 'Dijkstra O((V+E) log V)',
                ],
                [
                    'route' => 'lab.database',
                    'title' => 'Database',
                    'icon' => 'database',
                    'principle' => 'CRUD + Relasi',
                    'description' => 'Penyimpanan data multi-user dan transaksi.',
                    'complexity' => 'Indexed query',
                ],
            ],
        ]);
    }
}
