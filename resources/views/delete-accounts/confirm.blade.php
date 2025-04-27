@extends('layouts.guest')

@section('title', "Mibawa: delete account Page")

@section('content')
    <form action="{{ route('confirm-account-deletion', $token) }}" method="POST" id="confirm-deletion-form" name="confirm-deletion-form" class="mb-3">
        @csrf

        @include('layouts.status')

        @if(session('success'))
            <div class="alert alert-success">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger">
                {{ session('error') }}
            </div>
        @endif
        <h4 id="maximum-reached"> </h4>


        <div class="mb-3">
            <h4>Enter the confirmation code:</h4>
            <p id="confirmation_code_display" style="font-size: 24px; font-weight: bold;"></p>
            <input type="text" name="confirmation_code" class="form-control" id="confirmation_code" placeholder="enter the text above here" autofocus required>
        </div>
        <button type="submit" class="btn btn-danger d-grid w-100" id="confirmButton" disabled>Confirm Account Deletion</button>
    </form>

    <div class="text-center">

    </div>
@endsection


@section('script')
    <script src="{{asset('')}}cms//js/pages-auth.js"></script>
    <script>
        var confirmationAttempts = 0;
        var maxAttempts = 3;
        var generatedCode;

        // Generate a random confirmation code
        function generateConfirmationCode() {
            var code = Math.random().toString(36).substring(2, 8).toUpperCase();
            return code;
        }

        // Update the code display
        function updateConfirmationCode() {
            generatedCode = generateConfirmationCode();
            var codeElement = document.getElementById('confirmation_code_display');
            codeElement.textContent = generatedCode;
            document.getElementById('confirmation_code').value = ''; // Clear the input field
            document.getElementById('confirmButton').disabled = true; // Disable the button
        }

        // Check if the entered code matches the generated code
        function checkConfirmationCode() {
            var enteredCode = document.getElementById('confirmation_code').value;

            if (enteredCode === generatedCode) {
                document.getElementById('confirmButton').disabled = false;
            } else {
                confirmationAttempts++;
                if (confirmationAttempts < maxAttempts) {
                    updateConfirmationCode();
                } else {
                    document.getElementById('maximum-reached').value = "Maximum attempts reached. please try again later";

                }
            }
        }

        // Call the checkConfirmationCode function when the user enters the code
        document.getElementById('confirmation_code').addEventListener('input', checkConfirmationCode);

        // Initial code generation when the page loads
        updateConfirmationCode();
    </script>
@endsection

