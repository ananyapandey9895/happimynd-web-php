<x-backend-layout>
  <x-slot name="title">
    Request Monthly Report
  </x-slot>
  <x-slot name="content">
    <!-- page content -->
    <div class="right_col" role="main">
      <div class="">
        <div class="row">
          <div class="col-md-12 ">
            <div class="x_panel">
              <div class="x_title">
                <h2>Request HappiBUDDY Monthly Report &mdash; {{ $user->username ?? 'User #'.$user->id }}</h2>
                <div class="clearfix"></div>
              </div>
              <div class="x_content">
                @include('Backend.includes.flash_message')
                <p class="text-muted">The selected psychologist will get a push notification and an email asking them to write and submit this user's monthly report from the HappiMynd app.</p>
                <br>
                <form class="form-horizontal form-label-left" method="POST" action="{{ route('admin.requestMonthlyReportOfBuddyUser', $user->id) }}">
                  @csrf
                  <div class="form-group row">
                    <label class="control-label col-md-3 col-sm-3">Psychologist<span class="required">*</span></label>
                    <div class="col-md-9 col-sm-9">
                      <select class="form-control" name="psychologist_id" required>
                        @foreach($psychologists as $psy)
                          <option value="{{ $psy->id }}" {{ (string) old('psychologist_id', $current_psychologist_id) === (string) $psy->id ? 'selected' : '' }}>
                            {{ $psy->first_name }} {{ $psy->last_name }}@if($psy->id == $current_psychologist_id) (current)@endif
                          </option>
                        @endforeach
                      </select>
                      @error('psychologist_id')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="form-group row">
                    <label class="control-label col-md-3 col-sm-3">Note to psychologist</label>
                    <div class="col-md-9 col-sm-9">
                      <textarea class="form-control" rows="3" name="note" maxlength="1000" placeholder="Optional, e.g. the period the report should cover">{{ old('note') }}</textarea>
                      @error('note')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="ln_solid"></div>
                  <div class="form-group">
                    <div class="col-md-9 col-sm-9 offset-md-3">
                      <a href="{{ url('admin/monthly-report-of-buddy-user/'.$user->id) }}" class="btn btn-secondary">Cancel</a>
                      <button type="submit" class="btn btn-success">Send Request to Psychologist</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- /page content -->
  </x-slot>
</x-backend-layout>
