<x-backend-layout>
  <x-slot name="title">
    Email Coupon
  </x-slot>
  <x-slot name="content">
    <!-- page content -->
    <div class="right_col" role="main">
      <div class="">
        <div class="row">
          <div class="col-md-12 ">
            <div class="x_panel">
              <div class="x_title">
                <h2>Email Coupon <b>{{ $coupon->code }}</b></h2>
                <div class="clearfix"></div>
              </div>
              <div class="x_content">
                <p>
                  {{ rtrim(rtrim(number_format((float) $coupon->discount_percent, 2, '.', ''), '0'), '.') }}% off
                  &middot; {{ $coupon->getStatus() }}
                  &middot; Expires: {{ $coupon->expired_at ? $coupon->expired_at->format('d M Y') : 'NA' }}
                  &middot; <a href="{{ route('admin.coupon.edit', ['id' => $coupon->id]) }}">Edit coupon</a>
                </p>

                @if(session('success'))
                  <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if(session('error'))
                  <div class="alert alert-danger">{{ session('error') }}</div>
                @endif
                @if(!$sendGridConfigured)
                  <div class="alert alert-warning">SendGrid is not set up on this server. Add <code>SENDGRID_API_KEY</code> and <code>MAIL_FROM_ADDRESS</code> (a SendGrid verified sender) to <code>.env</code> before sending.</div>
                @endif

                <form class="form-horizontal form-label-left" enctype="multipart/form-data" method="POST" action="{{ route('admin.coupon.email.send', ['id' => $coupon->id]) }}">
                  @csrf
                  <div class="form-group row">
                    <label class="control-label col-md-3 col-sm-3">Email addresses<span class="required">*</span></label>
                    <div class="col-md-9 col-sm-9">
                      <input type="file" name="email_file" accept=".csv, .xlsx" required>
                      <br><small class="text-muted">Excel/CSV with columns <code>email_address</code> and <code>name</code>, the same sheet format as Generate Codes. Invalid and duplicate emails are skipped.</small>
                      @error('email_file')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="form-group row">
                    <label class="control-label col-md-3 col-sm-3">Attachment (PDF)</label>
                    <div class="col-md-9 col-sm-9">
                      <input type="file" name="pdf_file" accept=".pdf">
                      <br><small class="text-muted">Optional, max 10 MB.</small>
                      @error('pdf_file')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="form-group row">
                    <label class="control-label col-md-3 col-sm-3">Subject<span class="required">*</span></label>
                    <div class="col-md-9 col-sm-9">
                      <input type="text" class="form-control" name="email_subject" value="{{ $defaultSubject }}" maxlength="255" required>
                      @error('email_subject')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="form-group row">
                    <label class="control-label col-md-3 col-sm-3">Email body<span class="required">*</span></label>
                    <div class="col-md-9 col-sm-9">
                      <textarea id="coupon-email-body" name="email_body">{{ $defaultBody }}</textarea>
                      <small class="text-muted">Placeholders, replaced for each person: {{ implode(' ', $placeholders) }}</small>
                      @error('email_body')<div class="alert alert-danger">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="ln_solid"></div>
                  <div class="form-group">
                    <div class="col-md-9 col-sm-9 offset-md-3">
                      <button type="submit" class="btn btn-success" @if(!$sendGridConfigured) disabled @endif>Send emails</button>
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </x-slot>
  <x-slot name="js">
    <script src="https://cdn.ckeditor.com/ckeditor5/24.0.0/classic/ckeditor.js"></script>
    <script type="text/javascript">
      ClassicEditor.create(document.querySelector('#coupon-email-body'))
        .catch(function (error) { console.error(error); });
    </script>
  </x-slot>
</x-backend-layout>
