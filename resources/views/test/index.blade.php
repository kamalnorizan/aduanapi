@foreach ($complaintRows as $complaintRow)
    <p>
        {{ $complaintRow->category_name }} / {{ $complaintRow->complaint_title }}:
        {{ $complaintRow->response_message ?? '-' }}
    </p>
@endforeach
