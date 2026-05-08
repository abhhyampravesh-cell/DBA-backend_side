
<!DOCTYPE html>
<html>
<head>
    <title>Signup</title>
</head>
<body>

    <h2>Signup Form</h2>

    <form method="POST" action="/signup">
        @csrf

        <label>Name:</label><br>
        <input type="text" name="name" required><br><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br><br>

        <button type="submit">Signup</button>
    </form>

</body>
</html>