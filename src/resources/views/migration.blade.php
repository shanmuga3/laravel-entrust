<?php echo '<?php' ?>

@php
    $userForeign = ['uuid' => 'foreignUuid', 'ulid' => 'foreignUlid'][$entrust['user_key_type'] ?? 'bigint'] ?? 'foreignId';
@endphp

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('{{ $entrust['tables']['roles'] }}', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('{{ $entrust['tables']['permissions'] }}', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('display_name')->nullable();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('{{ $entrust['tables']['role_user'] }}', function (Blueprint $table) {
            $table->foreignId('{{ $entrust['foreign_keys']['role'] }}')
                ->constrained('{{ $entrust['tables']['roles'] }}')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->{{ $userForeign }}('{{ $entrust['foreign_keys']['user'] }}')
                ->constrained('{{ $entrust['user_table'] }}')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->primary(['{{ $entrust['foreign_keys']['user'] }}', '{{ $entrust['foreign_keys']['role'] }}']);
        });

        Schema::create('{{ $entrust['tables']['permission_role'] }}', function (Blueprint $table) {
            $table->foreignId('{{ $entrust['foreign_keys']['permission'] }}')
                ->constrained('{{ $entrust['tables']['permissions'] }}')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('{{ $entrust['foreign_keys']['role'] }}')
                ->constrained('{{ $entrust['tables']['roles'] }}')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();

            $table->primary(['{{ $entrust['foreign_keys']['permission'] }}', '{{ $entrust['foreign_keys']['role'] }}']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('{{ $entrust['tables']['permission_role'] }}');
        Schema::dropIfExists('{{ $entrust['tables']['role_user'] }}');
        Schema::dropIfExists('{{ $entrust['tables']['permissions'] }}');
        Schema::dropIfExists('{{ $entrust['tables']['roles'] }}');
    }
};
