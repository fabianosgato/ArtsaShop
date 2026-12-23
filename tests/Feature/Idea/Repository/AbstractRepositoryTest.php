<?php
/**
 * Fabiano Gato
 *
 * NOTICE OF LICENSE
 *
 * Permission is hereby granted, free of charge, to any person obtaining a copy
 * of this software and associated documentation files (the "Software"), to deal
 *
 * É concedida permissão, gratuitamente, a qualquer pessoa que obtenha uma cópia
 * deste software e arquivos de documentação associados
 *
 *****************************************************
 *
 * @copyright    Copyright (c) Fabiano Gato
 * @author       Fabiano Gato <fabianogattoti@gmail.com>
 *
 */
declare(strict_types=1);

namespace Tests\Feature\Idea\Repository;

use App\Models\CatalogProductTag;
use App\Models\User;
use Idea\Framework\Repository\AbstractRepository;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AbstractRepositoryTest extends TestCase
{

    use DatabaseTransactions;

    public function testCreate()
    {

        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $model = $repository::firstOrCreate(
            attributes: [
                'email' => 'create@example.com',
                'email_verified_at' => null,
            ],
            values: [
                'name' => 'Usuário Teste',
                'group_id' => 1,
                'password' => bcrypt('password'),
                'remember_token' => '',
                'status' => true,
            ]
        );

        $this->assertInstanceOf(User::class, $model);

        $this->assertDatabaseHas('sys_users', [
            'email' => 'create@example.com',
            'name' => 'Usuário Teste',
        ]);

    }

    public function testCreateExistingRecord()
    {

        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $user = $this->makeUser();

        $model = $repository::firstOrCreate(
            [
                'email' => $user->email,
            ],
            [
                'name' => 'Outro Nome',
                'status' => true,
            ]
        );

        $this->assertNotNull($user);
        $this->assertSame($user->getKey(), $model->getKey());

        $this->assertDatabaseCount(
            'sys_users',
            User::query()->count()
        );

    }

    public function testUpdate(): void
    {
        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $user = $this->makeUser();

        $newName = 'Nome atualizado pelo teste';

        $update = $repository::update(
            $user->getKey(),
            [
                'name' => $newName,
            ]
        );

        $this->assertIsInt($update);

        $this->assertEquals(1, $update);

        $this->assertDatabaseHas('sys_users', [
            'user_id' => $user->getKey(),
            'name' => $newName,
        ]);

    }

    public function testGetData()
    {
        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $builder = $repository::getData();

        $this->assertInstanceOf(
            Builder::class,
            $builder
        );

    }

    public function testFind()
    {

        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $user = $this->makeUser();

        $model = $repository::find($user->getKey());

        $this->assertInstanceOf(User::class, $model);

    }

    public function testDelete(): void
    {
        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $user = $this->makeUser();

        $delete = $repository::delete($user->getKey());

        $this->assertIsInt($delete);

        $this->assertEquals(1, $delete);

        $this->assertModelMissing($user);

    }

    public function testAll(): void
    {
        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $models = $repository::all();

        $this->assertInstanceOf(
            Collection::class,
            $models
        );

        $this->assertCount(
            User::query()->count(),
            $models
        );

        $this->assertEquals(
            User::query()->pluck('user_id')->sort()->values()->all(),
            $models->pluck('user_id')->sort()->values()->all()
        );

    }

    public function testLoadModel()
    {

        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $model = $repository::loadModel();

        $this->assertInstanceOf(User::class, $model);
        $this->assertInstanceOf(Model::class, $model);

    }

    public function testFindRecordNonexistent()
    {

        $repository = new class extends AbstractRepository {
            protected static $model = User::class;
        };

        $user = $repository::find(2);

        $this->assertNull($user);

    }


    public function testUpdateRespectsFillable(): void
    {
        $tag = CatalogProductTag::query()->create([
            'tag_name' => 'Tag A',
            'slug_key' => 'tag-a',
        ]);

        $repository = new class extends AbstractRepository {
            protected static $model = CatalogProductTag::class;
        };

        $updated = $repository::update($tag->tag_id, [
            'tag_name' => 'Tag B',
            'tag_id' => 999, // não fillable: deve ser ignorado
        ]);

        $this->assertSame(1, $updated);

        $fresh = $tag->fresh();

        $this->assertSame('Tag B', $fresh->tag_name);
        $this->assertSame($tag->tag_id, $fresh->tag_id);
    }

    public function testUpdateReturnsZeroWhenRecordDoesNotExist(): void
    {
        $repository = new class extends AbstractRepository {
            protected static $model = CatalogProductTag::class;
        };

        $this->assertSame(0, $repository::update(999999, ['tag_name' => 'X']));
    }


    public function testFirstOrCreateReturnsSameRecordForExistingAttributes(): void
    {
        $repository = new class extends AbstractRepository {
            protected static $model = CatalogProductTag::class;
        };

        $slug = 'tag-x-' . uniqid();

        $first = $repository::firstOrCreate(
            attributes: ['slug_key' => $slug],
            values: ['tag_name' => 'Tag X']
        );

        // Segunda chamada com values diferentes NÃO duplica
        $second = $repository::firstOrCreate(
            attributes: ['slug_key' => $slug],
            values: ['tag_name' => 'Outro nome']
        );

        $this->assertSame($first->tag_id, $second->tag_id);
        $this->assertSame('Tag X', $second->tag_name);
        $this->assertSame(1, CatalogProductTag::query()->where('slug_key', $slug)->count());
    }

    public function testCreateAlwaysCreatesRecord(): void
    {
        $repository = new class extends AbstractRepository {
            protected static $model = CatalogProductTag::class;
        };

        $name = 'Repetida-' . uniqid();

        $repository::create(['tag_name' => $name, 'slug_key' => 'rep-a-' . uniqid()]);
        $repository::create(['tag_name' => $name, 'slug_key' => 'rep-b-' . uniqid()]);

        $this->assertSame(2, CatalogProductTag::query()->where('tag_name', $name)->count());
    }


    /**
     * Cria um usuário isolado para o teste
     */
    private function makeUser(): User
    {
        return User::query()->create([
            'name' => 'Usuário Teste',
            'email' => 'create-' . uniqid() . '@example.com',
            'group_id' => 1,
            'password' => bcrypt('password'),
            'status' => true,
        ]);
    }

}
