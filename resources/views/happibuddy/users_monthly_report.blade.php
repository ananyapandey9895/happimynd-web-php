<x-backend-layout>
  <x-slot name="title">
    Users Monthly Report
  </x-slot>
  <x-slot name="content">
    <!-- page content -->
    <div class="right_col" role="main">
      <div class="">
        <div class="page-title">
          <div class="title_left">
            <h3>Users Monthly Report @if($user) &mdash; {{ $user->username }} @endif</h3>
          </div>
          <div class="title_right" style="text-align: right;">
            <a href="{{ route('admin.requestMonthlyReportOfBuddyUser', $user_id) }}" class="btn btn-success">Request Monthly Report</a>
          </div>
        </div>
        <div class="clearfix"></div>

        @if(Session::has("error"))
          <div class="alert alert-danger">{{ Session::get("error") }}</div>
        @endif
        @if(Session::has("success"))
          <div class="alert alert-success">{{ Session::get("success") }}</div>
        @endif

      </div>
      <div class="x_content">
        <div class="row">
          <div class="col-sm-12">
            <div class="card-box table-responsive custom-change-table">
              @if($requests->isNotEmpty())
              <h4>Report requests</h4>
              <table class="table table-striped table-bordered" style="width:100%">
                <thead>
                        <tr>
                          <th>Requested on</th>
                          <th>Psychologist</th>
                          <th>Requested by</th>
                          <th>Note</th>
                          <th>Status</th>
                        </tr>
                </thead>
                <tbody>
                        @foreach($requests as $req)
                        <tr>
                          <td>{{ optional($req->created_at)->format('d M Y') ?? 'N/A' }}</td>
                          <td>{{ $req->psychologist ? $req->psychologist->first_name.' '.$req->psychologist->last_name : 'N/A' }}</td>
                          <td>{{ $req->requestedByAdmin ? $req->requestedByAdmin->first_name.' '.$req->requestedByAdmin->last_name : 'N/A' }}</td>
                          <td>{{ $req->note ?: '-' }}</td>
                          <td>
                            @if($req->submitted_at)
                              <span class="badge badge-success">Submitted {{ $req->submitted_at->format('d M Y') }}</span>
                            @else
                              <span class="badge badge-warning">Waiting for psychologist</span>
                            @endif
                          </td>
                        </tr>
                        @endforeach
                </tbody>
              </table>
              <br>
              @endif

              <h4>Submitted reports</h4>

              <table id="datatable-buttons" class="table table-striped table-bordered" style="width:100%">
                <thead>
                        <tr>
                          <th>S.NO</th>
                          <th>Date</th>
                          <th>Psychologist</th>
                          <th>Session status</th>
                          <th>Presenting complaints</th>
                          <th>Session summary</th>
                          <th>Homework asigned</th>
                          <th>Plan for next session / Remarks</th>
                        </tr>
                </thead>
                <tbody>
                        <?php
                          $i=0;
                        ?>
                        @foreach($list as $row)

                        <tr>
                          <td>{{ ++$i }}</td>
                          <td>{{ optional($row->created_at)->format('d M Y') ?? 'N/A' }}</td>
                          <td>{{ $row->psychologist ? $row->psychologist->first_name.' '.$row->psychologist->last_name : 'N/A' }}</td>
                          <td>{{ $row->session_status }}</td>
                          <td>{{ $row->presenting_complaints }}</td>
                          <td>{{ $row->session_summary }}</td>
                          <td>{{ $row->hardword_asigned }}</td>
                          <td>{{ $row->plan_for_next_session }}</td>
                        </tr>
                        @endforeach
                </tbody>

              </table>

            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- /page content -->


  </x-slot>
</x-backend-layout>
