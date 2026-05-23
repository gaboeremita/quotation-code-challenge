@extends('layouts.app')

@section('content')
  <div class="min-h-screen flex items-center justify-center bg-gray-100 py-12">
    <div
      x-data="quotationForm()"
      x-init="init"
      class="w-full max-w-md bg-white p-8 rounded-lg shadow"
    >
      <h1 class="text-2xl font-semibold mb-6">Get New Quotation</h1>

      <form
        @submit.prevent="submit"
        class="space-y-4"
      >
        <div>
          <label class="block text-sm font-medium mb-1">Ages</label>

          <div class="flex gap-2">
            <input
              type="number"
              x-model="newAge"
              @keydown.enter.prevent="addAge"
              min="18"
              max="70"
              placeholder="Enter age (18-70)"
              class="flex-1 border rounded px-3 py-2"
            >
            <button
              type="button"
              @click="addAge"
              class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300"
            >
              Add
            </button>
          </div>

          <template x-if="ageError">
            <p
              class="text-red-600 text-xs mt-1"
              x-text="ageError"
            ></p>
          </template>

          <div class="flex flex-wrap gap-2 mt-2">
            <template
              x-for="(age, index) in ages"
              :key="index"
            >
              <span class="inline-flex items-center gap-1 bg-blue-100 text-blue-800 px-3 py-1 rounded-full text-sm">
                <span x-text="age"></span>
                <button
                  type="button"
                  @click="removeAge(index)"
                  class="hover:text-blue-900 font-bold"
                >
                  ×
                </button>
              </span>
            </template>
          </div>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Currency</label>
          <select
            x-model="currency_id"
            class="w-full border rounded px-3 py-2"
            required
          >
            <option value="EUR">€ (Euro)</option>
            <option value="GBP">£ (Pound Sterling)</option>
            <option value="USD">$ (United States Dollar)</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Start Date</label>
          <input
            type="date"
            x-model="start_date"
            class="w-full border rounded px-3 py-2"
            required
          >
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">End Date</label>
          <input
            type="date"
            x-model="end_date"
            class="w-full border rounded px-3 py-2"
            required
          >
        </div>

        <template x-if="error">
          <p
            class="text-red-600 text-sm"
            x-text="error"
          ></p>
        </template>

        <button
          type="submit"
          :disabled="loading"
          class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 disabled:opacity-50"
        >
          <span x-text="loading ? 'Calculating...' : 'Get Quotation'"></span>
        </button>
      </form>

      <template x-if="result">
        <div class="mt-6 p-4 bg-green-50 border border-green-200 rounded">
          <h2 class="font-semibold mb-2">Your quotation</h2>
          <p class="text-sm">
            <span class="font-medium">Reference ID:</span>
            <span x-text="result.quotation_id"></span>
          </p>
          <p class="text-sm">
            <span class="font-medium">Total:</span>
            <span x-text="formatCurrency(result.total, result.currency_id)"></span>
          </p>
        </div>
      </template>

      <div class="mt-8 pt-8 border-t">
        <h2 class="text-xl font-semibold mb-4">Look Up Quotation</h2>

        <form
          @submit.prevent="fetchQuotation"
          class="space-y-4"
        >
          <div>
            <label class="block text-sm font-medium mb-1">Quotation ID</label>
            <input
              type="number"
              x-model="lookupId"
              min="1"
              class="w-full border rounded px-3 py-2"
              required
            >
          </div>

          <template x-if="lookupError">
            <p
              class="text-red-600 text-sm"
              x-text="lookupError"
            ></p>
          </template>

          <button
            type="submit"
            :disabled="lookupLoading"
            class="w-full bg-gray-700 text-white py-2 rounded hover:bg-gray-800 disabled:opacity-50"
          >
            <span x-text="lookupLoading ? 'Fetching...' : 'Fetch Quotation'"></span>
          </button>
        </form>

        <template x-if="lookupResult">
          <div class="mt-6 p-4 bg-blue-50 border border-blue-200 rounded">
            <h3 class="font-semibold mb-2">Found Quotation</h3>
            <p class="text-sm">
              <span class="font-medium">ID:</span>
              <span x-text="lookupResult.quotation_id"></span>
            </p>
            <p class="text-sm">
              <span class="font-medium">Total:</span>
              <span x-text="formatCurrency(lookupResult.total, lookupResult.currency_id)"></span>
            </p>
          </div>
        </template>
      </div>
    </div>
  </div>

  <script>
    function quotationForm() {
      return {
        ages: [],
        newAge: '',
        ageError: null,
        currency_id: 'EUR',
        start_date: '',
        end_date: '',
        error: null,
        loading: false,
        result: null,
        lookupId: '',
        lookupError: null,
        lookupLoading: false,
        lookupResult: null,

        init() {
          if (!sessionStorage.getItem('token')) {
            window.location.href = '/login';
          }
        },

        addAge() {
          this.ageError = null;
          const age = parseInt(this.newAge, 10);

          if (isNaN(age) || age < 18 || age > 70) {
            this.ageError = 'Age must be a number between 18 and 70.';
            return;
          }

          this.ages.push(age);
          this.newAge = '';
        },

        removeAge(index) {
          this.ages.splice(index, 1);
        },

        formatCurrency(amount, currency) {
          return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: currency,
          }).format(amount);
        },

        resetForm() {
          this.ages = [];
          this.newAge = '';
          this.currency_id = 'EUR';
          this.start_date = '';
          this.end_date = '';
        },

        async submit() {
          if (this.ages.length === 0) {
            this.error = 'Please add at least one age.';
            return;
          }

          this.loading = true;
          this.error = null;
          this.result = null;

          try {
            const response = await fetch('/api/quotation', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'Authorization': `Bearer ${sessionStorage.getItem('token')}`,
              },
              body: JSON.stringify({
                age: this.ages.join(','),
                currency_id: this.currency_id,
                start_date: this.start_date,
                end_date: this.end_date,
              }),
            });

            const result = await response.json();

            if (response.status === 401) {
              sessionStorage.removeItem('token');
              window.location.href = '/login';
              return;
            }

            if (!response.ok) {
              this.error = result.message || 'Something went wrong';
              return;
            }

            this.result = result.data;

            this.resetForm();
          } catch (err) {
            this.error = 'Network error. Please try again.';
          } finally {
            this.loading = false;
          }
        },

        async fetchQuotation() {
          this.lookupLoading = true;
          this.lookupError = null;
          this.lookupResult = null;

          try {
            const response = await fetch(`/api/quotation/${this.lookupId}`, {
              method: 'GET',
              headers: {
                'Accept': 'application/json',
                'Authorization': `Bearer ${sessionStorage.getItem('token')}`,
              },
            });

            const result = await response.json();

            if (response.status === 401) {
              sessionStorage.removeItem('token');
              window.location.href = '/login';
              return;
            }

            if (!response.ok) {
              this.lookupError = result.message || 'Could not fetch quotation';
              return;
            }

            this.lookupResult = result.data;
            this.lookupId = '';
          } catch (err) {
            this.lookupError = 'Network error. Please try again.';
          } finally {
            this.lookupLoading = false;
          }
        },
      };
    }
  </script>
@endsection
