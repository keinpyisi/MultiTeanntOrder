<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\ProductMainCategoryInput;
use App\Http\Repositories\Tenant\Back\Json\ProductMainCategoryRepository;
use App\Support\PerformanceProfiler;
use Throwable;

/**
 * Class ProductMainCategoryService
 *
 * Handle use-cases for Product Main Categories
 * (一覧 / 作成 / 更新 / 削除).
 */
class ProductMainCategoryService
{
    protected ProductMainCategoryRepository $repository;

    /**
     * DI で Repository を受け取る
     */
    public function __construct(ProductMainCategoryRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    /**
     * 一覧取得（検索・ソート・ページング）
     *
     * @return mixed LengthAwarePaginator|Collection|array
     */
    public function index(ProductMainCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        // ここではロジックを書かず、Repository に丸投げ
        return $this->repository->index($inputs);
    }

    /**
     * 新規作成
     *
     * @throws Throwable
     */
    public function store(ProductMainCategoryInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($input);
    }

    /**
     * 単一取得
     */
    public function show(string|int $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show((string) $id);
    }

    /**
     * 1件取得
     */
    public function show_cd(string $code): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show_cd((string) $code);
    }

    /**
     * 更新
     */
    public function update(ProductMainCategoryInput $input, string|int $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($input, (string) $id);
    }

    /**
     * 削除
     *
     * @throws Throwable
     */
    public function destroy(string|int $id): bool
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy((string) $id);
    }

    /**
     * Dropdown list retrieval
     */
    public function form_list(ProductMainCategoryInput $input)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->form_list($input);
    }
}
