<?php

namespace App\Http\Controllers\Admin;

use App\Models\Tag;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class MediaTagsController extends AdminController
{
    const INSERT_SUCCESS_MESSAGE = 'نجاح، تم الإضافة بنجاح';
    const UPDATE_SUCCESS = 'نجاح، تم التعديل بنجاح';
    const DELETE_SUCCESS = 'نجاح، تم الحذف بنجاح';
    const EXECUTION_ERROR = 'عذراً، حدث خطأ أثناء تنفيذ العملية';
    const NOT_FOUND = 'عذراً، لا يمكن العثور على البيانات';

    public function __construct()
    {
        parent::__construct();
        parent::$data['active_menu'] = 'digital_media_tags';
    }

    public function getIndex()
    {
        return view('admin.digital_media.tags.view', parent::$data);
    }

    public function getList(Request $request)
    {
        $name = $request->get('name');
        $rows = (new Tag())->getSearch($name);

        $datatable = DataTables::of($rows);

        $datatable->editColumn('name_ar', fn ($row) => e($row->name_ar ?: 'N/A'));
        $datatable->editColumn('name_en', fn ($row) => e($row->name_en ?: '—'));
        $datatable->editColumn('slug', fn ($row) => e($row->slug));

        $datatable->addColumn('actions', function ($row) {
            return view('admin.digital_media.tags.parts.actions', ['id' => $row->id])->render();
        });

        $datatable->rawColumns(['actions']);
        return $datatable->make(true);
    }

    public function getAdd()
    {
        return view('admin.digital_media.tags.add', parent::$data);
    }

    public function postAdd(Request $request)
    {
        $data = $request->only(['name_ar', 'name_en', 'slug']);

        $validator = Validator::make($data, [
            'name_ar' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255|unique:tags,slug',
        ]);

        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('digital_media.tags.add'))->withInput();
        }

        if (empty($data['slug'])) {
            $data['slug'] = Tag::uniqueSlug($data['name_en'] ?: $data['name_ar']);
        }

        if (Tag::create($data)) {
            $request->session()->flash('success', self::INSERT_SUCCESS_MESSAGE);
            return redirect(route('digital_media.tags.view'));
        }

        $request->session()->flash('danger', self::EXECUTION_ERROR);
        return redirect(route('digital_media.tags.add'))->withInput();
    }

    public function getEdit(Request $request, $id)
    {
        try {
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.tags.view'));
        }

        $info = Tag::find($id);
        if (!$info) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.tags.view'));
        }

        parent::$data['info'] = $info;
        return view('admin.digital_media.tags.edit', parent::$data);
    }

    public function postEdit(Request $request, $id)
    {
        try {
            $encryptedId = $id;
            $id = Crypt::decrypt($id);
        } catch (DecryptException $e) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.tags.view'));
        }

        $info = Tag::find($id);
        if (!$info) {
            $request->session()->flash('danger', self::NOT_FOUND);
            return redirect(route('digital_media.tags.view'));
        }

        $data = $request->only(['name_ar', 'name_en', 'slug']);

        $validator = Validator::make($data, [
            'name_ar' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'slug' => 'nullable|string|max:255|unique:tags,slug,' . $id,
        ]);

        if ($validator->fails()) {
            $request->session()->flash('danger', $validator->messages());
            return redirect(route('digital_media.tags.edit', ['id' => $encryptedId]))->withInput();
        }

        if ($info->update($data)) {
            $request->session()->flash('success', self::UPDATE_SUCCESS);
            return redirect(route('digital_media.tags.view'));
        }

        $request->session()->flash('danger', self::EXECUTION_ERROR);
        return redirect(route('digital_media.tags.edit', ['id' => $encryptedId]))->withInput();
    }

    public function postDelete(Request $request)
    {
        try {
            $id = Crypt::decrypt($request->get('id'));
        } catch (DecryptException $e) {
            return response()->json(['status' => 'error', 'message' => 'Error Decode']);
        }

        $info = Tag::find($id);
        if (!$info) {
            return response()->json(['status' => 'error', 'message' => self::NOT_FOUND]);
        }

        if ($info->delete()) {
            return response()->json(['status' => 'success', 'message' => self::DELETE_SUCCESS]);
        }

        return response()->json(['status' => 'error', 'message' => self::EXECUTION_ERROR]);
    }
}
