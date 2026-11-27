<?php

use App\Enums\GraphNodeType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('graph_nodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 20)->default(GraphNodeType::Pond->value);
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();

            $table->index(['farm_id', 'type'], 'graph_nodes_farm_type_index');
        });

        Schema::create('graph_edges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_node_id')->constrained('graph_nodes')->cascadeOnDelete();
            $table->foreignId('to_node_id')->constrained('graph_nodes')->cascadeOnDelete();
            $table->decimal('distance_km', 6, 2);
            $table->timestamps();

            // Satu jalur hanya boleh didefinisikan sekali untuk setiap arah.
            $table->unique(['from_node_id', 'to_node_id'], 'graph_edges_pair_unique');
            $table->index('to_node_id', 'graph_edges_to_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('graph_edges');
        Schema::dropIfExists('graph_nodes');
    }
};
