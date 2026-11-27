<?php

namespace Tests\Unit\DataStructures;

use App\DataStructures\Graph;
use PHPUnit\Framework\TestCase;

class GraphTest extends TestCase
{
    private function sampleGraph(): Graph
    {
        $graph = new Graph;
        $graph->addVertex('gudang');
        $graph->addVertex('peternakan');
        $graph->addVertex('kolam-a');
        $graph->addVertex('kolam-b');

        $graph->addEdge('gudang', 'peternakan', 0.5);
        $graph->addEdge('peternakan', 'kolam-a', 0.4);
        $graph->addEdge('peternakan', 'kolam-b', 1.2);
        $graph->addEdge('kolam-a', 'kolam-b', 0.3);

        return $graph;
    }

    public function test_add_vertex_and_edge(): void
    {
        $graph = $this->sampleGraph();

        $this->assertTrue($graph->hasVertex('gudang'));
        $this->assertSame(4, $graph->vertexCount());
        $this->assertArrayHasKey('peternakan', $graph->neighbors('gudang'));
    }

    public function test_edges_are_bidirectional_by_default(): void
    {
        $graph = new Graph;
        $graph->addEdge('a', 'b', 1.5);

        $this->assertSame(1.5, $graph->neighbors('a')['b']);
        $this->assertSame(1.5, $graph->neighbors('b')['a']);
    }

    public function test_bfs_visits_level_by_level(): void
    {
        $graph = $this->sampleGraph();

        $this->assertSame(['gudang', 'peternakan', 'kolam-a', 'kolam-b'], $graph->bfs('gudang'));
    }

    public function test_dfs_visits_depth_first(): void
    {
        $graph = $this->sampleGraph();
        $order = $graph->dfs('gudang');

        $this->assertSame('gudang', $order[0]);
        $this->assertCount(4, $order);
    }

    public function test_dijkstra_finds_shortest_path(): void
    {
        $graph = $this->sampleGraph();
        $result = $graph->shortestPath('gudang', 'kolam-b');

        $this->assertSame(['gudang', 'peternakan', 'kolam-a', 'kolam-b'], $result['path']);
        $this->assertEqualsWithDelta(1.2, $result['cost'], 0.0001);
    }

    public function test_dijkstra_returns_null_cost_for_unreachable_vertex(): void
    {
        $graph = new Graph;
        $graph->addEdge('a', 'b', 1);
        $graph->addVertex('terisolasi');

        $result = $graph->shortestPath('a', 'terisolasi');

        $this->assertSame([], $result['path']);
        $this->assertNull($result['cost']);
    }

    public function test_remove_edge_and_vertex(): void
    {
        $graph = $this->sampleGraph();

        $this->assertTrue($graph->removeEdge('gudang', 'peternakan'));
        $this->assertArrayNotHasKey('peternakan', $graph->neighbors('gudang'));

        $this->assertTrue($graph->removeVertex('kolam-a'));
        $this->assertFalse($graph->hasVertex('kolam-a'));
        $this->assertArrayNotHasKey('kolam-a', $graph->neighbors('peternakan'));
    }

    public function test_to_array_preserves_isolated_vertices(): void
    {
        $graph = new Graph;
        $graph->addVertex('sendirian');

        $this->assertSame(['sendirian' => []], $graph->toArray());
    }
}
