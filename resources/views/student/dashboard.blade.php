<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-900 leading-tight">
            {{ __('Student Dashboard') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <!-- Financial Summary -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-t-4 border-indigo-600">
                    <p class="text-sm font-medium text-gray-500">Total Invoiced</p>
                    <p class="mt-2 text-2xl font-bold text-gray-900">{{ number_format($totalInvoiced, 2) }} DZD</p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-t-4 border-emerald-600">
                    <p class="text-sm font-medium text-gray-500">Total Paid</p>
                    <p class="mt-2 text-2xl font-bold text-emerald-700">{{ number_format($totalPaid, 2) }} DZD</p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-t-4 border-amber-500">
                    <p class="text-sm font-medium text-gray-500">Remaining Balance</p>
                    <p class="mt-2 text-2xl font-bold text-amber-600">{{ number_format($totalRemaining, 2) }} DZD</p>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 border-t-4 border-blue-600">
                    <p class="text-sm font-medium text-gray-500">Active Scholarships</p>
                    <p class="mt-2 text-2xl font-bold text-blue-700">{{ $activeScholarshipsCount }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <!-- Universities -->
                <a href="{{ route('student.university.show') }}"
                    class="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6 border-l-4 border-indigo-600">
                        <h4 class="text-lg font-semibold text-gray-900">My University</h4>
                        <p class="text-sm text-gray-600">View your university</p>
                    </div>
                </a>

                <!-- Departments -->
                <a href="{{ route('student.department.show') }}"
                    class="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6 border-l-4 border-green-600">
                        <h4 class="text-lg font-semibold text-gray-900">My Department</h4>
                        <p class="text-sm text-gray-600">View your department</p>
                    </div>
                </a>

                <!-- Fees (my department) -->
                <a href="{{ route('student.fees.index') }}"
                    class="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6 border-l-4 border-amber-600">
                        <h4 class="text-lg font-semibold text-gray-900">Fees</h4>
                        <p class="text-sm text-gray-600">Fees for your department</p>
                    </div>
                </a>

                <!-- My Invoices -->
                <a href="{{ route('student.invoices.index') }}"
                    class="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6 border-l-4 border-teal-600">
                        <h4 class="text-lg font-semibold text-gray-900">My Invoices</h4>
                        <p class="text-sm text-gray-600">View your invoices</p>
                    </div>
                </a>

                <!-- My Payments -->
                <a href="{{ route('student.payments.index') }}"
                    class="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6 border-l-4 border-pink-600">
                        <h4 class="text-lg font-semibold text-gray-900">My Payments</h4>
                        <p class="text-sm text-gray-600">View your payments</p>
                    </div>
                </a>

                <!-- My Scholarship Awards -->
                <a href="{{ route('student.scholarship-awards.index') }}"
                    class="block bg-white overflow-hidden shadow-sm sm:rounded-lg hover:shadow-md transition">
                    <div class="p-6 border-l-4 border-blue-600">
                        <h4 class="text-lg font-semibold text-gray-900">My Scholarships</h4>
                        <p class="text-sm text-gray-600">View your scholarship awards</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
</x-app-layout>