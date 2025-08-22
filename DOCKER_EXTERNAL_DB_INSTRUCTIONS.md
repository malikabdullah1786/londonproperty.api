# How to Run with an External MySQL Server

If you already have a MySQL server running, you can connect the application container directly to it. Here are the steps:

---

## Step 1: Load the Database Schema

**This is a crucial step.** You must manually import the database schema and data into your existing MySQL server. The SQL file to import is `lp_dashboard.sql`.

You can do this using a visual tool like MySQL Workbench or via the command line. Here is a sample command:

```bash
# Replace <user> and <database_name> with your details
mysql -u <user> -p <database_name> < lp_dashboard.sql
```
Make sure the database and user exist on your server and that the user has the correct permissions.

---

## Step 2: Build the Application Image

This step is the same as before. Build the PHP application image using the `Dockerfile`.

```bash
docker build -t php-app .
```

---

## Step 3: Run the Application Container

Now, run the application container and point it to your existing MySQL server using environment variables.

The key is to set `DB_HOST` to the correct address for your MySQL server.

*   **If MySQL is on your local machine (the Docker host):** Use the special DNS name `host.docker.internal`. This is the recommended way for Docker Desktop (Mac/Windows).

```bash
docker run -d \
  -p 8080:80 \
  --name web-app \
  -e DB_HOST=host.docker.internal \
  -e DB_USER=YOUR_DATABASE_USER \
  -e DB_PASSWORD=YOUR_DATABASE_PASSWORD \
  -e DB_NAME=YOUR_DATABASE_NAME \
  php-app
```

**Replace `YOUR_DATABASE_USER`, `YOUR_DATABASE_PASSWORD`, and `YOUR_DATABASE_NAME` with the actual credentials for your MySQL server.**

*   **If your MySQL server is on a different machine:** Replace `host.docker.internal` with the IP address or hostname of that server.

*   **If your MySQL server runs on a non-standard port:** You need to include the port in the `DB_HOST` variable, for example: `-e DB_HOST=host.docker.internal:3307`.

Your application should now be running at `http://localhost:8080` and connected to your external MySQL database.
