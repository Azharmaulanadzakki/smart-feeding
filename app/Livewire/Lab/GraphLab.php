<?php

namespace App\Livewire\Lab;

use App\DataStructures\Graph;
use App\Models\GraphEdge;
use App\Models\GraphNode;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Lab — Graph')]
class GraphLab extends Component
{
    /** @var array<string, array<string, float>> */
    public array $adjacency = [];

    public string $vertex = '';

    public string $from = '';

    public string $to = '';

    public string $weight = '1';

    public string $start = '';

    public string $end = '';

    public string $resultTitle = '';

    /** @var array<int, string> */
    public array $traversal = [];

    /** @var array{path: array<int, string>, cost: float|null}|null */
    public ?array $shortest = null;

    /** @var array<int, array{message: string, tone: string}> */
    public array $log = [];

    public function mount(): void
    {
        $this->loadFromDatabase();
    }

    public function loadFromDatabase(): void
    {
        $graph = new Graph;

        $nodes = GraphNode::query()->orderBy('name')->get(['id', 'name', 'type']);
        $edges = GraphEdge::query()->get(['from_node_id', 'to_node_id', 'distance_km']);

        foreach ($nodes as $node) {
            $graph->addVertex($this->key($node->id), ['label' => $node->name, 'type' => $node->type->label()]);
        }

        foreach ($edges as $edge) {
            $graph->addEdge($this->key($edge->from_node_id), $this->key($edge->to_node_id), (float) $edge->distance_km);
        }

        $this->adjacency = $graph->toArray();
        $this->start = $this->start !== '' ? $this->start : (array_key_first($this->adjacency) ?? '');
        $this->resetResult();

        $this->record("Graf dimuat dari database: {$graph->vertexCount()} vertex, ".count($edges).' edge.', 'info');
    }

    public function addVertex(): void
    {
        $this->validate(['vertex' => ['required', 'string', 'max:40']]);

        $graph = $this->graph();
        $graph->addVertex($this->vertex);
        $this->adjacency = $graph->toArray();

        $this->record("addVertex(\"{$this->vertex}\") → vertex ditambahkan.", 'success');
        $this->vertex = '';
    }

    public function addEdge(): void
    {
        $this->validate([
            'from' => ['required', 'string', 'max:40'],
            'to' => ['required', 'string', 'max:40'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:1000'],
        ], [
            'weight.min' => 'Bobot jarak minimal 0.1 km.',
        ]);

        if ($this->from === $this->to) {
            $this->record('Vertex asal dan tujuan tidak boleh sama.', 'warning');

            return;
        }

        $graph = $this->graph();
        $graph->addEdge($this->from, $this->to, (float) $this->weight);
        $this->adjacency = $graph->toArray();

        $this->record("addEdge(\"{$this->from}\", \"{$this->to}\", {$this->weight} km) → edge dua arah dibuat.", 'success');
        $this->to = '';
    }

    public function removeVertex(string $vertex): void
    {
        $graph = $this->graph();
        $removed = $graph->removeVertex($vertex);
        $this->adjacency = $graph->toArray();

        $this->record(
            $removed ? "removeVertex(\"{$vertex}\") → vertex dan edge terkait dihapus." : "Vertex \"{$vertex}\" tidak ditemukan.",
            $removed ? 'warning' : 'neutral'
        );

        $this->resetResult();
    }

    public function removeEdge(string $from, string $to): void
    {
        $graph = $this->graph();
        $removed = $graph->removeEdge($from, $to);
        $this->adjacency = $graph->toArray();

        $this->record(
            $removed ? "removeEdge(\"{$from}\", \"{$to}\") → edge dihapus." : 'Edge tidak ditemukan.',
            $removed ? 'warning' : 'neutral'
        );

        $this->resetResult();
    }

    public function runBfs(): void
    {
        $this->validateStart();

        $graph = $this->graph();
        $this->traversal = $graph->bfs($this->start);
        $this->shortest = null;
        $this->resultTitle = "BFS dari \"{$this->start}\"";

        $this->record('BFS selesai — menelusuri level per level dengan Queue.', 'info');
    }

    public function runDfs(): void
    {
        $this->validateStart();

        $graph = $this->graph();
        $this->traversal = $graph->dfs($this->start);
        $this->shortest = null;
        $this->resultTitle = "DFS dari \"{$this->start}\"";

        $this->record('DFS selesai — menelusuri sedalam mungkin dengan Stack.', 'info');
    }

    public function runDijkstra(): void
    {
        $this->validate([
            'start' => ['required', 'string'],
            'end' => ['required', 'string', 'different:start'],
        ], [
            'end.different' => 'Titik tujuan harus berbeda dari titik awal.',
        ]);

        $graph = $this->graph();
        $this->shortest = $graph->shortestPath($this->start, $this->end);
        $this->traversal = $this->shortest['path'];
        $this->resultTitle = "Dijkstra \"{$this->start}\" → \"{$this->end}\"";

        $this->record(
            $this->shortest['cost'] === null
                ? 'Tidak ada jalur yang menghubungkan kedua vertex.'
                : 'Jalur terpendek ditemukan dengan total '.number_format($this->shortest['cost'], 2, ',', '.').' km.',
            $this->shortest['cost'] === null ? 'warning' : 'success'
        );
    }

    public function render()
    {
        $labels = GraphNode::query()
            ->get(['id', 'name'])
            ->mapWithKeys(fn ($node) => [$this->key($node->id) => $node->name]);

        return view('livewire.lab.graph', [
            'labels' => $labels,
            'vertexCount' => count($this->adjacency),
            'edgeCount' => intdiv(array_sum(array_map('count', $this->adjacency)), 2),
            'vertices' => array_keys($this->adjacency),
        ]);
    }

    private function graph(): Graph
    {
        $graph = new Graph;

        foreach (array_keys($this->adjacency) as $vertex) {
            $graph->addVertex($vertex);
        }

        foreach ($this->adjacency as $from => $neighbors) {
            foreach ($neighbors as $to => $weight) {
                $graph->addEdge($from, $to, (float) $weight, bidirectional: false);
            }
        }

        return $graph;
    }

    private function validateStart(): void
    {
        $this->validate(['start' => ['required', 'string']], [
            'start.required' => 'Pilih titik awal terlebih dahulu.',
        ]);
    }

    private function key(int $nodeId): string
    {
        return 'n'.$nodeId;
    }

    private function resetResult(): void
    {
        $this->traversal = [];
        $this->shortest = null;
        $this->resultTitle = '';
    }

    private function record(string $message, string $tone): void
    {
        array_unshift($this->log, ['message' => $message, 'tone' => $tone]);
        $this->log = array_slice($this->log, 0, 8);
    }
}
