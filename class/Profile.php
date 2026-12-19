<?php
class Profile {
    private $conn;
    private $table = "profile";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getProfile() {
        $query = "SELECT * FROM " . $this->table . " ORDER BY id ASC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateProfile($id, $fullName, $headline, $subHeadline, $bio, $university, $degree, $location, $email, $phone, $linkedin, $github, $company, $roleIntern, $internProject, $siteContent = null) {
        $query = "UPDATE " . $this->table . " SET 
            full_name = ?, 
            headline = ?, 
            sub_headline = ?, 
            bio = ?, 
            university = ?, 
            degree = ?, 
            location = ?, 
            email = ?, 
            phone = ?, 
            linkedin_url = ?, 
            github_url = ?, 
            company = ?, 
            role_intern = ?, 
            intern_project = ?,
            site_content = COALESCE(?, site_content)
            WHERE id = ?";

        $stmt = $this->conn->prepare($query);
        return $stmt->execute([
            $fullName, 
            $headline, 
            $subHeadline, 
            $bio, 
            $university, 
            $degree, 
            $location, 
            $email, 
            $phone, 
            $linkedin, 
            $github, 
            $company, 
            $roleIntern, 
            $internProject,
            $siteContent,
            $id
        ]);
    }

    public function getCertifications() {
        $query = "SELECT * FROM certifications ORDER BY display_order ASC, id ASC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function addCertification($title, $organization, $year, $order = 0) {
        $query = "INSERT INTO certifications (title, organization, year, display_order) VALUES (?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$title, $organization, $year, $order]);
    }

    public function deleteCertification($id) {
        $query = "DELETE FROM certifications WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$id]);
    }
}
?>
