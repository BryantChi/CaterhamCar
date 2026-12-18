<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\HomePageInfo;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;
use App\Models\HomePageInfo as HomePage;

class HomePageInfoController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new HomePageInfo(), function (Grid $grid) {
            $grid->disableFilterButton();
            $grid->showColumnSelector();
            // 显示快捷编辑按钮
            $grid->showQuickEditButton();
            $grid->column('id')->sortable();
            $grid->column('slide_setting')->hide();
            $grid->column('slide_setting_mob')->hide();
            $grid->column('created_at');
            $grid->column('updated_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->equal('id');

            });

            $info = HomePage::all();
            if (count($info) > 0) {
                $grid->disableCreateButton();
            }
            $grid->disableFilter();
        });
    }

    /**
     * Make a show builder.
     *
     * @param mixed $id
     *
     * @return Show
     */
    protected function detail($id)
    {
        return Show::make($id, new HomePageInfo(), function (Show $show) {
            $show->panel()
                ->tools(function ($tools) {
                    // $tools->disableEdit();
                    // $tools->disableList();
                    // $tools->disableDelete();
                    // 显示快捷编辑按钮
                    $tools->showQuickEdit();

            });
            $show->field('id');
            $show->field('slide_setting');
            $show->field('slide_setting_mob');
            $show->field('created_at');
            $show->field('updated_at');
        });
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    protected function form()
    {
        return Form::make(new HomePageInfo(), function (Form $form) {
            $form->display('id');
            // $form->text('slide_setting');
            $form->array('slide_setting', function ($table) {
                $table->number('sort', __('順序'))->default(1)->attribute(['min' => 1, 'max' => 99])->required();
                $table->text('title', __('標題'))->required();
                $table->text('sub_title', __('副標題'));
                $table->image('slide_img', __('圖片'))->move('images/slide/'.date('Ym'))->maxSize(1024)->required();//->rules('mimes:jpg,jpeg,png,gif')
                $table->url('video_url', __('YouTube影片網址'));
            })->saving(function ($v) {
                // 過濾空白項目（標題或圖片為空的項目）
                if (is_array($v)) {
                    $v = array_filter($v, function($item) {
                        return !empty($item['title']) && !empty($item['slide_img']);
                    });
                    // 重新索引陣列
                    $v = array_values($v);
                    // 依照 sort 欄位排序後再存儲
                    usort($v, function($a, $b) {
                        return ($a['sort'] ?? 999) <=> ($b['sort'] ?? 999);
                    });
                }
                return json_encode($v);
            });

            $form->array('slide_setting_mob', function ($table) {
                $table->number('sort', __('順序'))->default(1)->attribute(['min' => 1, 'max' => 99]);
                $table->text('title', __('標題'));
                $table->text('sub_title', __('副標題'));
                $table->image('slide_img', __('圖片'))->move('images/slide/'.date('Ym'))->maxSize(1024);//->rules('mimes:jpg,jpeg,png,gif')
                $table->url('video_url', __('YouTube影片網址'));
            })->saving(function ($v) {
                // 過濾空白項目（標題或圖片為空的項目）
                if (is_array($v)) {
                    $v = array_filter($v, function($item) {
                        return !empty($item['title']) && !empty($item['slide_img']);
                    });
                    // 重新索引陣列
                    $v = array_values($v);
                    // 依照 sort 欄位排序後再存儲
                    if (!empty($v)) {
                        usort($v, function($a, $b) {
                            return ($a['sort'] ?? 999) <=> ($b['sort'] ?? 999);
                        });
                    }
                }
                return json_encode($v);
            });

            $form->display('created_at');
            $form->display('updated_at');

            // 表單提交前驗證
            $form->saving(function (Form $form) {
                $slideData = $form->input('slide_setting');
                $slideMobData = $form->input('slide_setting_mob');

                // 過濾掉空白項目後再驗證
                if (is_array($slideData)) {
                    $slideData = array_filter($slideData, function($item) {
                        return !empty($item['title']) && !empty($item['slide_img']);
                    });

                    // 驗證 slide_setting 的 sort 不重複
                    if (!empty($slideData)) {
                        $sortValues = array_column($slideData, 'sort');
                        if (count($sortValues) !== count(array_unique($sortValues))) {
                            return $form->response()->error('桌面版輪播：順序不可重複，請確保每個輪播的順序號碼都不同！');
                        }
                    }
                }

                // 驗證 slide_setting_mob 的 sort 不重複（手機版可為空）
                if (is_array($slideMobData)) {
                    $slideMobData = array_filter($slideMobData, function($item) {
                        return !empty($item['title']) && !empty($item['slide_img']);
                    });

                    // 只有在有資料時才驗證
                    if (!empty($slideMobData)) {
                        $sortValues = array_column($slideMobData, 'sort');
                        if (count($sortValues) !== count(array_unique($sortValues))) {
                            return $form->response()->error('手機版輪播：順序不可重複，請確保每個輪播的順序號碼都不同！');
                        }
                    }
                }
            });
        });
    }
}
