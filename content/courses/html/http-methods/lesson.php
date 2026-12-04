<h2>Understand the topic</h2>
<p>HTTP methods express the intended operation. GET retrieves a representation and should not perform requested state-changing actions. HEAD retrieves response metadata without a response body. POST submits processing, PUT replaces a target representation, PATCH applies partial changes, and DELETE requests removal. Method semantics do not replace authentication, authorization, input validation, or protections against forged requests.</p>
<h2>Worked example</h2>
<pre><code>&lt;table&gt;&lt;caption&gt;Common method intentions&lt;/caption&gt;&lt;tr&gt;&lt;th scope=&quot;col&quot;&gt;Method&lt;/th&gt;&lt;th scope=&quot;col&quot;&gt;Typical purpose&lt;/th&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;GET&lt;/td&gt;&lt;td&gt;Retrieve data&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;HEAD&lt;/td&gt;&lt;td&gt;Retrieve metadata&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;POST&lt;/td&gt;&lt;td&gt;Submit data for processing&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;PUT&lt;/td&gt;&lt;td&gt;Replace a representation&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;PATCH&lt;/td&gt;&lt;td&gt;Apply partial changes&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;DELETE&lt;/td&gt;&lt;td&gt;Request removal&lt;/td&gt;&lt;/tr&gt;&lt;tr&gt;&lt;td&gt;OPTIONS&lt;/td&gt;&lt;td&gt;Discover communication options&lt;/td&gt;&lt;/tr&gt;&lt;/table&gt;</code></pre>
<p>Ordinary HTML forms directly support GET and POST for network submission. Other methods are commonly used through JavaScript clients or server-side conventions.</p>
<h2>Practice</h2>
<p>Choose a method for a search form and explain why a delete action should not be a normal GET link.</p>
<details><summary>Show a suggested answer</summary><pre><code>Use GET for a search. Deletion changes state, so a GET link is inappropriate and can be triggered by crawlers, previews, or prefetching.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume POST automatically provides security or encryption. Validate the request and use HTTPS.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
