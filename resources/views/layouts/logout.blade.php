<div style="margin-top: 30px;">
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <a href="{{ route('logout') }}" onclick="event.preventDefault(); this.closest('form').submit();"
           style="
           /*height: 80px;*/
           width: 100px;
           box-shadow: 0px 0px 5px black;
           border-radius: 10px;
           padding: 10px;
           text-decoration: none;
            background-color: #00a8b3;
            color: white;
            font-variant: all-small-caps;
            "
        >Logout</a>
    </form>
</div>
