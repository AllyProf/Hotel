<div class="modal fade" id="posReportModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header pos-modal-header">
        <h5 class="modal-title" id="posReportModalTitle">{{ __('Report') }}</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body p-0">
        <div class="table-responsive">
          <table class="table table-bordered mb-0 pos-table" id="posReportTable">
            <thead id="posReportThead"></thead>
            <tbody id="posReportTbody"></tbody>
            <tfoot id="posReportTfoot"></tfoot>
          </table>
        </div>
      </div>
      <div class="modal-footer pos-modal-footer">
        <button type="button" class="btn btn-primary" data-dismiss="modal">{{ __('Close') }}</button>
      </div>
    </div>
  </div>
</div>
