<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSliderRequest;
use App\Http\Requests\UpdateSliderRequest;
use App\Models\Slider;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * CRUD slider đa vị trí (zone). Danh sách zone khai báo tại Slider::ZONES.
 */
class SliderController extends Controller
{
    /**
     * Danh sách slider, lọc theo vị trí.
     */
    public function index(Request $request): View
    {
        $sliders = Slider::query()
            ->when($request->filled('zone'), function ($query) use ($request) {
                $query->where('zone', $request->string('zone'));
            })
            ->orderBy('zone')
            ->orderBy('sort')
            ->paginate(20)
            ->withQueryString();

        return view('admin.sliders.index', compact('sliders'));
    }

    /**
     * Form tạo slider.
     */
    public function create(): View
    {
        return view('admin.sliders.form', ['slider' => new Slider()]);
    }

    /**
     * Lưu slider mới.
     */
    public function store(StoreSliderRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $data['image'] = $request->file('image')->store($this->imageDir(), 'public');

        if ($request->hasFile('mobile_image')) {
            $data['mobile_image'] = $request->file('mobile_image')->store($this->imageDir(), 'public');
        }

        $data['status'] = $request->boolean('status');

        Slider::query()->create($data);

        return redirect()
            ->route('admin.sliders.index')
            ->with('status', 'Đã tạo slider.');
    }

    /**
     * Form sửa slider.
     */
    public function edit(Slider $slider): View
    {
        return view('admin.sliders.form', compact('slider'));
    }

    /**
     * Cập nhật slider, thay ảnh nếu upload mới.
     */
    public function update(UpdateSliderRequest $request, Slider $slider): RedirectResponse
    {
        $data = $request->validated();

        foreach (['image', 'mobile_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($slider->{$field}) {
                    Storage::disk('public')->delete($slider->{$field});
                }
                $data[$field] = $request->file($field)->store($this->imageDir(), 'public');
            } else {
                unset($data[$field]); // không upload mới thì giữ ảnh cũ
            }
        }

        $data['status'] = $request->boolean('status');

        $slider->update($data);

        return redirect()
            ->route('admin.sliders.index')
            ->with('status', 'Đã cập nhật slider.');
    }

    /**
     * Xoá slider kèm file ảnh.
     */
    public function destroy(Slider $slider): RedirectResponse
    {
        foreach (['image', 'mobile_image'] as $field) {
            if ($slider->{$field}) {
                Storage::disk('public')->delete($slider->{$field});
            }
        }

        $slider->delete();

        return redirect()
            ->route('admin.sliders.index')
            ->with('status', 'Đã xoá slider.');
    }

    /**
     * Thư mục lưu ảnh slider theo năm/tháng.
     */
    private function imageDir(): string
    {
        return 'sliders/' . date('Y/m');
    }
}
