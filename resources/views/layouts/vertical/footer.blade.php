<!-- Footer -->
<footer class="content-footer footer bg-footer-theme text-center text-white"  style="background-color: #caced1;">
    <div class="container-xxl d-flex flex-wrap justify-content-between py-2 flex-md-row flex-column">
        <div class="mb-2 mb-md-0 fw-bolder" style="color: gray;">
            © <script>
                document.write(new Date().getFullYear())
            </script>
            <a  class="footer-link fw-bolder">
                mbc...inspiring the nation
            </a>
        </div>
        <div>
            <a href="{{ config('mbc.footer.developer_website') }}" class="footer-link me-4" target="_blank">
                <span>{{ config('mbc.footer.powered_by') }} </span><b> {{ config('mbc.footer.developer') }}</b>
            </a>
        </div>
    </div>
</footer>
<!-- / Footer -->
