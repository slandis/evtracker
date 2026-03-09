<nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
    <div class="container-fluid"> <a class="navbar-brand" href="#">EV Tracker</a> <button class="navbar-toggler"
            type="button" data-bs-toggle="collapse" data-bs-target="#navbarCollapse" aria-controls="navbarCollapse"
            aria-expanded="false" aria-label="Toggle navigation"> <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarCollapse">
            <ul class="navbar-nav me-auto mb-2 mb-md-0">
                <li class="nav-item"> <a id="home" class="nav-link active" aria-current="page" href="/">Home</a> </li>
                <li class="nav-item"> <a id="garage" class="nav-link" href="/garage.php">My Garage</a> </li>
                <li class="nav-item"> <a id="data" class="nav-link" href="/sessions.php">View Data</a> </li>
            </ul>
            <ul class="navbar-nav d-flex align-items-right">
                <li class="nav-item"> <a class="nav-link"><?php echo $auth->getEmail(); ?></a> </li>
                <li class="nav-item"> <a class="nav-link" href="/api/logout.php">Logout</a> </li>
            </ul>
        </div>
    </div>
</nav>