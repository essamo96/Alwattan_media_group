<?php

namespace App\Http\Controllers\Admin;

use App\Models\MediaCategory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class MediaCategoriesController extends AdminController
{
    const INSERT_SUCCESS_MESSAGE = 'نجاح، تم الإضافة بنجاح';
    const UPDATE_SUCCESS = 'نجاح، تم التعديل بنجاح';
    const DELETE_SUCCESS = 'نجاح، تم الحذف بنجاح';
    const EXECUTION_ERROR = 'عذراً، حدث خطأ أثناء تنفيذ العملية';
    const NOT_FOUND = 'عذراً، لا يمكن العثور على البيانات';
    const ACTIVATION_SUCCESS = 'نجاح، تم التفعيل بنجاح';
    const DISABLE_SUCCESS = 'نجاح، تم التعطيل بنجاح';

    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'digital_media_categories';
    }

    public function getIndex()
    {
        return view('admin.digital_media.categories.view', parent::$data);
    }

    public function getList(Request $request)
    {
        $name = $request->get('name');
        $type = $request->get('type');
        $rows = (new MediaCategory())->getSearch($name, $type);

        $datatable = DataTables::of($rows);

        $datatable->editColumn('name_ar', function ($row) {
            return e($row->name_ar ?: 'N/A');
        });

        $datatable->editColumn('name_en', function ($row) {
            return e($row->name_en ?: '—');
        });

        $datatable->editColumn('type', function ($row) {
            $labels = MediaCategory::TYPES;
            return e($labels[$row->type]['ar'] ?? $row->type);
        });

        $datatable->editColumn('is_active', function ($row) {
            return view('admin.digital_media.categories.parts.status', [
                'id' => $row->id,
                'status' => $row->is_active ? 1 : 0,
            ])->render();
        });

        $datatable->addColumn('sort_handle', function ($row) {
            return '<span class="btn btn-sm btn-light sort-handle cursor-move" data-id="' . e(Crypt::encrypt($row->id)) . '"><i class="ki-duotone ki-abstract-14 fs-4"><span class="path1"></span><span class="path2"></span></i></span>';
        });

        $datatable->addColumn('actions', function ($row) {
            return view('admin.digital_media.categories.parts.actions', [
                'id' => $row->id,
            ])->render();
        });

        $datatable->rawColumns(['is_active', 'sort_handle', 'actions']);
        return $datatable->make(true);
    }

    public function getAdd()
    {
        parent::$data['types'] = MediaCategory::TYPES;
        return view('admin.digital_media.categories.add', parent::$data);
    }

    public function postAdd(Request $request)
    {
        $data = $request->only([
            'slug', 'type', 'name_ar', 'name_en', 'description_ar', 'description_en', 'sort_order',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $validator = Validator::make($data, [
            'name_ar' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'type' => 'required|in:' . implode(',', array_keys(MediaCategory::TYPES)),
            'slug' => 'nullable|string|max:255|unique:media_categories,slug',
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('digital_media.categories.add'))->withInput();
        }

        if (empty($data['slug'])) {
            $data['slug'] = MediaCategory::uniqueSlug($data['name_en'] ?: $data['name_ar']);
        }

        $created = MediaCategory::create($data);
        if ($created) {
            $request->session()->flash('success', self::INSERT_SUCCESS_MESSAGE);
            return redirect(route('digital_media.categories.view'));
        }

        $request->session()->flash('danger', self::EXECUTION_ERROR);
        return redirect(route('digital_media.categories.add'))->withInput();
    }

    public function getEdit(Request $request, $id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.categories.view'));
        }

        $info = MediaCategory::find($id);
        if (!$info) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.categories.view'));
        }

        parent::$data['info'] = $info;
        parent::$data['types'] = MediaCategory::TYPES;
        return view('admin.digital_media.categories.edit', parent::$data);
    }

    public function postEdit(Request $request, $id)
    {
        try {
            $encryptedId = $id;
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.categories.view'));
        }

        $info = MediaCategory::find($id);
        if (!$info) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.categories.view'));
        }

        $data = $request->only([
            'slug', 'type', 'name_ar', 'name_en', 'description_ar', 'description_en', 'sort_order',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) ($data['sort_order'] ?? 0);

        $validator = Validator::make($data, [
            'name_ar' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'type' => 'required|in:' . implode(',', array_keys(MediaCategory::TYPES)),
            'slug' => 'nullable|string|max:255|unique:media_categories,slug,' . $id,
            'sort_order' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('digital_media.categories.edit', ['id' => $encryptedId]))->withInput();
        }

        if ($info->update($data)) {
            $request->session()->flash('success', self::UPDATE_SUCCESS);
            return redirect(route('digital_media.categories.view'));
        }

        $request->session()->flash('danger', self::EXECUTION_ERROR);
        return redirect(route('digital_media.categories.edit', ['id' => $encryptedId]))->withInput();
    }

    public function postStatus(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $info = MediaCategory::find($id);
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        $info->is_active = !$info->is_active;
        if ($info->save()) {
            return response()->json([
                'status' => 'success',
                'message' => $info->is_active ? self::ACTIVATION_SUCCESS : self::DISABLE_SUCCESS,
                'type' => $info->is_active ? 'yes' : 'no',
            ]);
        }

        return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
    }

    public function postDelete(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $info = MediaCategory::find($id);
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        if ($info->delete()) {
            return response()->json(['status' => 'success', 'message' => self::DELETE_SUCCESS]);
        }

        return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
    }

    public function postSort(Request $request)
    {
        $order = $request->get('order', []);
        if (!is_array($order) || empty($order)) {
            return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
        }

        foreach ($order as $index => $encryptedId) {
            try {
                $id = Crypt::decrypt($encryptedId);
            } catch (DecryptException $e) {
                continue;
            }
            MediaCategory::where('id', $id)->update(['sort_order' => (int) $index + 1]);
        }

        return response()->json(['status' => 'success', 'message' => self::UPDATE_SUCCESS]);
    }
}
