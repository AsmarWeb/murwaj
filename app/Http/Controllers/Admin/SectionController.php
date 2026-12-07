<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSectionRequest;
use App\Http\Requests\UpdateSectionRequest;
use App\Models\Section;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SectionController extends Controller
{
    public $section;

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $sections = Section::paginate(5);
        $sectionCount = Section::count();

        if (request()->has('search')) {
            $sections->where('name', 'Like', '%'.request()->input('search').'%');
        }

        return view('admin.sections.index', compact('sections', 'sectionCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.sections.create');
    }

    /**
     * Store a newly created resource in storage.
     */

    public function store(StoreSectionRequest $request)
    {
        $section = new Section;
        $section->name = $request->name;
        $section->name_ar = $request->name_ar;
        $section->slug = strtolower(str_replace(' ', '-', $request->name));

        $storedImage = null;

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = Str::uuid().'.'.$image->extension();

            $storedImage = $image->storeAs(
                'section-suggest',
                $imageName,
                'public'
            );

            if ($storedImage === false) {
                throw new \RuntimeException('Unable to store section image.');
            }

            $section->image = $imageName;
        }

        try {
            $section->save();
        } catch (\Throwable $error) {
            if ($storedImage !== null) {
                Storage::disk('public')->delete($storedImage);
            }

            throw $error;
        }

        return redirect()->route('sections.index')
            ->with('message', 'Sections Added Successfully');
    }

    /**
     * Display the specified resource.
     */
    public function show(Section $section)
    {
        return view('admin.sections.show');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $section_info = Section::findOrFail($id);

        return view('admin.sections.edit', compact('section_info'));
    }

    /**
     * Update the specified resource in storage.
     */

    public function update(UpdateSectionRequest $request, $id)
    {
        $section = Section::findOrFail($id);
        $oldImage = $section->image;

        $section->name = $request->name;
        $section->name_ar = $request->name_ar;
        $section->slug = strtolower(str_replace(' ', '-', $request->name));

        $storedImage = null;
        $newImageName = null;

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $newImageName = Str::uuid().'.'.$image->extension();

            $storedImage = $image->storeAs(
                'section-suggest',
                $newImageName,
                'public'
            );

            if ($storedImage === false) {
                throw new \RuntimeException('Unable to store section image.');
            }

            $section->image = $newImageName;
        }

        try {
            $section->save();
        } catch (\Throwable $error) {
            if ($storedImage !== null) {
                Storage::disk('public')->delete($storedImage);
            }

            throw $error;
        }

        if (
            $storedImage !== null
            && is_string($oldImage)
            && $oldImage !== ''
            && basename($oldImage) === $oldImage
        ) {
            Storage::disk('public')->delete('section-suggest/'.$oldImage);
        }

        return redirect()->route('sections.index')
            ->with('message', 'Sections Updated Successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Section $section)
    {
        $section->delete();

        return redirect()->route('sections.index')->with('message', 'Section deleted Successfully');
    }
}
