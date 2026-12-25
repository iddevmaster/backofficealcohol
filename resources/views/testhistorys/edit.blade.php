<x-app-layout>
<h1 class="text-xl font-semibold mb-4">แก้ไขผลการทดสอบ</h1>
<form action="{{ route('histories.update', \App\Helpers\HashidsHelper::encode($history->id)) }}" method="post" class="bg-white p-6 rounded-lg border max-w-3xl mx-auto">
  @csrf @method('PUT')
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
      <label class="block text-sm font-medium mb-1">พนักงาน</label>
      <select name="tester_id" class="w-full rounded-md border-gray-300" required>
        @foreach($employees as $employee)
          <option value="{{ $employee->id }}" @selected(old('tester_id', $history->tester_id) == $employee->id)>{{ $employee->first_name }} {{ $employee->last_name }} ({{ $employee->emp_id }})</option>
        @endforeach
      </select>
      @error('tester_id') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">ระดับแอลกอฮอล์ (mg/L)</label>
      <input type="number" step="0.01" min="0" name="alcohol_level" value="{{ old('alcohol_level', $history->alcohol_level) }}" class="w-full rounded-md border-gray-300" required>
      @error('alcohol_level') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">วันที่ตรวจ</label>
      <input type="datetime-local" name="testing_date" value="{{ old('testing_date', \Carbon\Carbon::parse($history->testing_date)->format('Y-m-d\TH:i')) }}" class="w-full rounded-md border-gray-300" required>
      @error('testing_date') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
    <div>
      <label class="block text-sm font-medium mb-1">SN เครื่อง</label>
      <input type="text" name="device_sn" value="{{ old('device_sn', $history->device_sn) }}" class="w-full rounded-md border-gray-300">
      @error('device_sn') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
    </div>
  </div>
  <div class="mt-6 flex gap-2">
    <button class="rounded-md bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">อัปเดต</button>
    <a href="{{ route('histories.index') }}" class="rounded-md border px-4 py-2 hover:bg-gray-50">ย้อนกลับ</a>
  </div>
</form>
</x-app-layout>
