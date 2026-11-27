<?php

namespace App\DataStructures;

/**
 * Graph berbobot dengan adjacency list.
 *
 * Dipakai untuk pemetaan lokasi peternakan dan jalur distribusi pakan.
 * Algoritma: BFS, DFS, dan Dijkstra (jarak terpendek).
 *
 * Kompleksitas: addVertex O(1), addEdge O(1), BFS/DFS O(V + E),
 * Dijkstra O((V + E) log V) dengan priority queue.
 */
class Graph
{
    /** @var array<string, array<string, float>> */
    private array $adjacency = [];

    /** @var array<string, mixed> */
    private array $meta = [];

    public function addVertex(string $vertex, mixed $meta = null): void
    {
        if (! isset($this->adjacency[$vertex])) {
            $this->adjacency[$vertex] = [];
        }

        if ($meta !== null) {
            $this->meta[$vertex] = $meta;
        }
    }

    public function addEdge(string $from, string $to, float $weight = 1.0, bool $bidirectional = true): void
    {
        $this->addVertex($from);
        $this->addVertex($to);

        $this->adjacency[$from][$to] = $weight;

        if ($bidirectional) {
            $this->adjacency[$to][$from] = $weight;
        }
    }

    public function removeEdge(string $from, string $to, bool $bidirectional = true): bool
    {
        $removed = false;

        if (isset($this->adjacency[$from][$to])) {
            unset($this->adjacency[$from][$to]);
            $removed = true;
        }

        if ($bidirectional && isset($this->adjacency[$to][$from])) {
            unset($this->adjacency[$to][$from]);
            $removed = true;
        }

        return $removed;
    }

    public function removeVertex(string $vertex): bool
    {
        if (! isset($this->adjacency[$vertex])) {
            return false;
        }

        unset($this->adjacency[$vertex], $this->meta[$vertex]);

        foreach ($this->adjacency as $from => $neighbors) {
            unset($this->adjacency[$from][$vertex]);
        }

        return true;
    }

    public function hasVertex(string $vertex): bool
    {
        return isset($this->adjacency[$vertex]);
    }

    /**
     * @return array<string, float>
     */
    public function neighbors(string $vertex): array
    {
        return $this->adjacency[$vertex] ?? [];
    }

    /**
     * @return array<int, string>
     */
    public function vertices(): array
    {
        return array_keys($this->adjacency);
    }

    public function vertexCount(): int
    {
        return count($this->adjacency);
    }

    public function edgeCount(): int
    {
        $total = array_sum(array_map('count', $this->adjacency));

        return intdiv($total, 2) + ($total % 2);
    }

    public function meta(string $vertex): mixed
    {
        return $this->meta[$vertex] ?? null;
    }

    /**
     * Breadth First Search.
     *
     * @return array<int, string>
     */
    public function bfs(string $start): array
    {
        if (! $this->hasVertex($start)) {
            return [];
        }

        $visited = [$start => true];
        $order = [];
        $queue = new Queue;
        $queue->enqueue($start);

        while (! $queue->isEmpty()) {
            $vertex = $queue->dequeue();
            $order[] = $vertex;

            foreach (array_keys($this->neighbors($vertex)) as $neighbor) {
                if (! isset($visited[$neighbor])) {
                    $visited[$neighbor] = true;
                    $queue->enqueue($neighbor);
                }
            }
        }

        return $order;
    }

    /**
     * Depth First Search (iteratif dengan stack).
     *
     * @return array<int, string>
     */
    public function dfs(string $start): array
    {
        if (! $this->hasVertex($start)) {
            return [];
        }

        $visited = [];
        $order = [];
        $stack = new Stack;
        $stack->push($start);

        while (! $stack->isEmpty()) {
            $vertex = $stack->pop();

            if (isset($visited[$vertex])) {
                continue;
            }

            $visited[$vertex] = true;
            $order[] = $vertex;

            foreach (array_reverse(array_keys($this->neighbors($vertex))) as $neighbor) {
                if (! isset($visited[$neighbor])) {
                    $stack->push($neighbor);
                }
            }
        }

        return $order;
    }

    /**
     * Dijkstra: jarak terpendek dari satu titik ke seluruh titik lain.
     *
     * @return array{distances: array<string, float>, previous: array<string, string|null>}
     */
    public function dijkstra(string $start): array
    {
        $distances = [];
        $previous = [];

        foreach ($this->vertices() as $vertex) {
            $distances[$vertex] = INF;
            $previous[$vertex] = null;
        }

        if (! $this->hasVertex($start)) {
            return ['distances' => $distances, 'previous' => $previous];
        }

        $distances[$start] = 0.0;

        $queue = new \SplPriorityQueue;
        $queue->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);
        $queue->insert($start, 0.0);

        $settled = [];

        while (! $queue->isEmpty()) {
            /** @var array{data: string, priority: float} $item */
            $item = $queue->extract();
            $vertex = $item['data'];

            if (isset($settled[$vertex])) {
                continue;
            }

            $settled[$vertex] = true;

            foreach ($this->neighbors($vertex) as $neighbor => $weight) {
                $candidate = $distances[$vertex] + $weight;

                if ($candidate < $distances[$neighbor]) {
                    $distances[$neighbor] = $candidate;
                    $previous[$neighbor] = $vertex;
                    // SplPriorityQueue adalah max-heap, jadi prioritas dinegasi.
                    $queue->insert($neighbor, -$candidate);
                }
            }
        }

        return ['distances' => $distances, 'previous' => $previous];
    }

    /**
     * Rekonstruksi jalur terpendek dari hasil Dijkstra.
     *
     * @return array{path: array<int, string>, cost: float|null}
     */
    public function shortestPath(string $start, string $end): array
    {
        $result = $this->dijkstra($start);
        $distances = $result['distances'];
        $previous = $result['previous'];

        if (! isset($distances[$end]) || ! is_finite($distances[$end])) {
            return ['path' => [], 'cost' => null];
        }

        $path = [];
        $current = $end;

        while ($current !== null) {
            array_unshift($path, $current);
            $current = $previous[$current] ?? null;
        }

        return ['path' => $path, 'cost' => $distances[$end]];
    }

    /**
     * Representasi adjacency list untuk visualisasi.
     *
     * @return array<string, array<string, float>>
     */
    public function toArray(): array
    {
        return $this->adjacency;
    }
}
