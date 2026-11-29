# CS-4485.0W1-Project-Task1

How to Run the Website Using XAMPP
1. Install XAMPP
Download and install XAMPP from https://www.apachefriends.org/.
2. Set Up the Project
Open the XAMPP installation folder.
Inside that folder, navigate to the htdocs folder
Clone the project repository into htdocs.
3. Start Apache and MySQL
Open the XAMPP Control Panel.
Click Start next to Apache.
Click Start next to MySQL.
Make sure both services are running (green highlight under the module column).
4. Set Up the Database
Open http://localhost/phpmyadmin/.
Create a database named art.
Import the project's SQL database file into the art database.
Verify that the required tables have been imported successfully ( click on “art” and validate that the required tables appear in the sidebar).
5. Configure the Database Connection
Open the project in VS Code.
Locate the PHP file containing the database connection settings.
Verify that the database name is art and the username and password match your local MySQL configuration.
Save any necessary changes.
6. Run the Website
Open a web browser.
Navigate to http://localhost/your-project-folder/index.php, replacing your-project-folder with the actual folder name inside htdocs.
The website should load and be ready to use.

